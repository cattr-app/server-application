"""Normalize Trivy vulnerability SARIF for GitHub code scanning.

Temporary workaround for upstream discussions #4432 and #9070.
Do not include image digests, installed versions or severity in identity.
"""
import hashlib
import json
import sys
from pathlib import Path


def normalize(report, image):
    for run in report["runs"]:
        seen = set()
        for result in run.get("results", []):
            package = next(
                line.removeprefix("Package: ")
                for line in result["message"]["text"].splitlines()
                if line.startswith("Package: ")
            )
            uri = result["locations"][0]["physicalLocation"]["artifactLocation"]["uri"]
            identity = json.dumps(
                [image, result["ruleId"], package, uri],
                separators=(",", ":"),
            )
            fingerprint = hashlib.sha256(identity.encode("utf-8")).hexdigest() + ":1"
            if fingerprint in seen:
                raise ValueError(f"Ambiguous Trivy finding identity: {identity}")
            seen.add(fingerprint)
            result.setdefault("partialFingerprints", {})[
                "primaryLocationLineHash"
            ] = fingerprint
    return report


def main():
    source = Path(sys.argv[1])
    output = Path(sys.argv[3])
    report = normalize(json.loads(source.read_text()), sys.argv[2])
    output.write_text(json.dumps(report, indent=2) + "\n")


if __name__ == "__main__":
    main()
