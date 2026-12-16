<?php

namespace App\Helpers;

use Exception;
use Filter;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Contracts\Database\Query\Builder;
use Illuminate\Pagination\AbstractPaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use ReflectionMethod;
use ReflectionNamedType;

class QueryHelper
{
    private const RESERVED_REQUEST_KEYWORDS = [
        'with',
        'withCount',
        'paginate',
        'perPage',
        'page',
        'with_deleted',
        'search',
    ];

    /**
     * Whether the model has such a column and a request may filter by it: hidden attributes never qualify.
     *
     * The schema and the database match column names case-insensitively, so the hidden attributes are
     * compared the same way, otherwise "PASSWORD" would pass for "password".
     *
     * `$columns` is the lowercase column listing of the model's table when the caller already has it,
     * which spares one schema query per checked column.
     *
     * @param string[]|null $columns
     */
    private static function isFilterableColumn(Model $model, string $column, ?array $columns = null): bool
    {
        if (in_array(strtolower($column), array_map('strtolower', $model->getHidden()), true)) {
            return false;
        }

        return $columns === null
            ? Schema::hasColumn($model->getTable(), $column)
            : in_array(strtolower($column), $columns, true);
    }

    /**
     * Keeps only the search fields that name a filterable column of the model or, as "relation.column",
     * of one of its relations. Anything else is dropped.
     *
     * The column listing of every table is read at most once per call, however many fields are requested.
     *
     * @param string[] $fields
     *
     * @return string[]
     */
    private static function filterSearchFields(Model $model, array $fields): array
    {
        $listings = [];
        $columnsOf = static function (Model $model) use (&$listings): array {
            return $listings[$model->getTable()]
                ??= array_map('strtolower', Schema::getColumnListing($model->getTable()));
        };

        $fields = array_unique(array_filter($fields, 'is_string'));

        return array_values(array_filter($fields, static function (string $field) use ($model, $columnsOf): bool {
            $parts = explode('.', $field);

            if (count($parts) === 1) {
                return self::isFilterableColumn($model, $parts[0], $columnsOf($model));
            }

            if (count($parts) !== 2 || !self::isRelation($model, $parts[0])) {
                return false;
            }

            $related = $model->{$parts[0]}()->getModel();

            return self::isFilterableColumn($related, $parts[1], $columnsOf($related));
        }));
    }

    /**
     * Whether the filter asks for a search that none of the requested fields lets the model serve.
     *
     * `apply()` skips such a search, so the model would be returned unsearched. A caller that merges
     * several models into one result uses this to let a model that cannot be searched contribute nothing.
     */
    public static function searchHasNoApplicableFields(Model $model, array $filter): bool
    {
        return isset($filter['search']['query'], $filter['search']['fields'])
            && self::filterSearchFields($model, $filter['search']['fields']) === [];
    }

    /**
     * Whether a filter key names a relation of the model. Only public methods declared to return
     * a Relation qualify, so a filter can never call an arbitrary model method such as save().
     */
    private static function isRelation(Model $model, string $name): bool
    {
        if (!method_exists($model, $name)) {
            return false;
        }

        $method = new ReflectionMethod($model, $name);
        $type = $method->getReturnType();

        return $method->isPublic()
            && !$method->isStatic()
            && $type instanceof ReflectionNamedType
            && is_a($type->getName(), Relation::class, true);
    }

    /**
     * @throws Exception
     */
    public static function apply(Builder $query, Model $model, array $filter = [], bool $first = true): void
    {
        $table = $model->getTable();
        $relations = [];

        if (isset($filter['limit'])) {
            $query->limit((int)$filter['limit']);
            unset($filter['limit']);
        }

        if (isset($filter['offset'])) {
            $query->offset((int)$filter['offset']);
            unset($filter['offset']);
        }

        if (isset($filter['orderBy'])) {
            $order_by = $filter['orderBy'];
            [$column, $dir] = isset($order_by[1]) ? array_values($order_by) : [$order_by[0], 'asc'];
            if (Schema::hasColumn($table, $column)) {
                $query->orderBy($column, $dir);
            }

            unset($filter['orderBy']);
        }

        if (isset($filter['with'])) {
            $query->with(self::getRelationsFilter($filter['with']));
        }

        if (isset($filter['withCount'])) {
            $query->withCount($filter['withCount']);
        }

        if (isset($filter['withSum'])) {
            foreach ($filter['withSum'] as $withSum) {
                $query->withSum(...$withSum);
            }
        }

        if (isset($filter['search']['query'], $filter['search']['fields'])) {
            $query = self::buildSearchQuery(
                $query,
                $model,
                $filter['search']['query'],
                $filter['search']['fields']
            );
        }

        if (isset($filter['where'])) {
            foreach ($filter['where'] as $key => $param) {
                if (str_contains($key, '.')) {
                    $params = explode('.', $key);
                    $domain = array_shift($params);
                    $filterParam = implode('.', $params);

                    if (!isset($relations[$domain])) {
                        $relations[$domain] = [];
                    }

                    $relations[$domain][$filterParam] = $param;
                } elseif (!in_array($key, static::RESERVED_REQUEST_KEYWORDS, true) &&
                    self::isFilterableColumn($model, $key)
                ) {
                    [$operator, $value] = is_array($param) ? array_values($param) : ['=', $param];

                    if (is_array($value) && $operator !== 'in') {
                        if ($operator === '=') {
                            $query->whereIn("$table.$key", $value);
                        } elseif ($operator === 'between' && count($value) >= 2) {
                            $query->whereBetween("$table.$key", [$value[0], $value[1]]);
                        }
                    } elseif ($operator === 'in') {
                        $inArgs = is_array($value) ? $value : [$value];
                        $query->whereIn("$table.$key", $inArgs);
                    } else {
                        $query->where("$table.$key", $operator, $value);
                    }
                }
            }
        }

        if (!empty($relations)) {
            foreach ($relations as $domain => $filters) {
                throw_unless(
                    self::isRelation($model, $domain),
                    ValidationException::withMessages(['where' => "Unknown relation $domain"])
                );

                /** @var Relation $relationQuery */
                $relationQuery = $model->{$domain}();

                $query->whereHas($domain, static function ($q) use ($filters, $relationQuery, $first) {
                    QueryHelper::apply($q, $relationQuery->getModel(), ['where' => $filters], $first);
                });
            }
        }
    }

    /**
     * @throws Exception
     */
    private static function getRelationsFilter(array $filter): array
    {
        $key = array_search('can', $filter, true);
        if ($key !== false) {
            array_splice($filter, $key, 1);

            Filter::listen(Filter::getActionFilterName(), static function ($data) {
                if ($data instanceof Model) {
                    $data->append('can');
                    return $data;
                }

                if ($data instanceof Collection) {
                    return $data->map(static fn(Model $el) => $el->append('can'));
                }

                if ($data instanceof AbstractPaginator) {
                    $data->setCollection($data->getCollection()->map(static fn(Model $el) => $el->append('can')));
                    return $data;
                }

                return $data;
            });
        }

        return $filter;
    }

    /**
     * @param Builder $query
     * @param string $search
     * @param string[] $fields
     *
     * @return Builder
     */
    private static function buildSearchQuery(Builder $query, Model $model, string $search, array $fields): Builder
    {
        $fields = self::filterSearchFields($model, $fields);

        if ($fields === []) {
            return $query;
        }

        $value = "%$search%";

        return $query->where(static function ($query) use ($value, $fields) {
            foreach ($fields as $field) {
                if (str_contains($field, '.')) {
                    [$relation, $relationField] = explode('.', $field);
                    $query->orWhereHas(
                        $relation,
                        static fn(Builder $query) => $query->where($relationField, 'like', $value)
                    );
                } else {
                    $query->orWhere($field, 'like', $value);
                }
            }
        });
    }

    public static function getValidationRules(): array
    {
        return [
            'limit' => 'sometimes|int',
            'offset' => 'sometimes|int',
            'orderBy' => 'sometimes|array|list|min:1|max:2',
            'orderBy.0' => 'required_with:orderBy|string',
            'orderBy.1' => ['sometimes', 'string', 'regex:/^(asc|desc)$/i'],
            'with.*' => 'sometimes|string',
            'withCount.*' => 'sometimes|string',
            'withSum.*.*' => 'sometimes|string',
            'search.query' => 'sometimes|string|nullable',
            'search.fields.*' => 'sometimes|string',
            'where' => 'sometimes|array',
        ];
    }
}
