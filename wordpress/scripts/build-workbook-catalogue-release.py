#!/usr/bin/env python3
"""Build an additive WooCommerce release from the reviewed workbook."""

import csv
import hashlib
import json
import re
import shutil
import sys
from collections import Counter, defaultdict
from pathlib import Path, PurePosixPath

ROOT = Path(__file__).resolve().parents[2]
DATA = ROOT / "wordpress/data"
MEDIA = ROOT / "apps/web/public"
APPROVED = {"PASS", "CORRECTED_WITH_EVIDENCE"}
FAMILIES = {"scissors", "cutters", "punches", "chisels", "knives"}
REFERENCE = re.compile(r"[A-Za-z0-9+./ -]{1,60}")


def load(path):
    return json.loads(path.read_text(encoding="utf-8"))


def require(condition, message):
    if not condition:
        raise ValueError(message)


def build(destination):
    source = load(DATA / "workbook-catalogue-verified-import.json")
    audit = load(DATA / "catalogue-audit/workbook-catalogue-verified-review.json")
    qa = load(DATA / "catalogue-audit/workbook-catalogue-verified-qa.json")
    baseline = load(DATA / "canonical-catalogue.json")["products"]
    require(audit["sourceWorkbookSha256"] == qa["sourceWorkbookSha256"], "Audit sources disagree")
    require(qa["sourceWorkbookSha256"] in source["sourceWorkbook"], "Import source does not match audit")
    require(len(source["products"]) == len(audit["rows"]) == qa["verifiedImportProducts"], "Workbook row counts differ")

    existing = defaultdict(set)
    for parent in baseline:
        references = {parent["code"], *(entry["code"] for entry in parent.get("catalogueCodes", []))}
        for reference in references:
            existing[reference].add(parent["familySlug"])

    approved = []
    covered = []
    ledger = []
    copy_assets = {}
    row_ids = set()
    for row, review in zip(source["products"], audit["rows"], strict=True):
        number = row["sourceRow"]
        family = row["familySlug"]
        code = row["code"]
        require(number not in row_ids, f"Duplicate workbook row {number}")
        row_ids.add(number)
        require(
            (number, row["id"], row["name"], code, row["mediaPath"])
            == (review["excelRow"], review["productId"], review["verifiedImportTitle"], review["publicCode"], review["assignedImage"]["mediaPath"]),
            f"Source and audit disagree at row {number}",
        )
        require(row["description"] == review["verifiedImportDescription"], f"Description differs at row {number}")
        require(family in FAMILIES and REFERENCE.fullmatch(code), f"Invalid family/reference at row {number}")
        require(row["price"] is None, f"Unexpected price at row {number}")
        status = review["status"]
        disposition = status
        if status in APPROVED:
            if code in existing:
                require(family in existing[code], f"Reference family mismatch at row {number}")
                disposition = "PRESERVE_BASELINE_REFERENCE"
                covered.append({"code": code, "family": family})
            else:
                image = review["assignedImage"]
                relative = PurePosixPath(row["mediaPath"].lstrip("/"))
                require(relative.parts[:2] == ("media", "catalogue-workbook") and ".." not in relative.parts, f"Invalid image path at row {number}")
                original = MEDIA / relative
                require(hashlib.sha256(original.read_bytes()).hexdigest() == image["sha256"], f"Image checksum differs at row {number}")
                copy_assets[relative] = original
                disposition = "ADD_IF_ABSENT"
                attrs = row["sourceAttributes"]
                configuration = {
                    "Size": attrs.get("size", ""),
                    "Profile": attrs.get("profile", ""),
                    "Finish": attrs.get("finish", ""),
                    "Catalogue Option": attrs.get("model", ""),
                    "Tip": attrs.get("tip", ""),
                }
                approved.append({
                    "row": number,
                    "id": row["id"],
                    "slug": row["slug"],
                    "family": family,
                    "code": code,
                    "name": row["name"],
                    "description": row["description"],
                    "configuration": {key: value for key, value in configuration.items() if value},
                    "media": relative.as_posix(),
                    "sha256": image["sha256"],
                })
        else:
            require(status in {"SOURCE_CONFLICT", "IMAGE_QUALITY_FAIL"}, f"Unknown status {status} at row {number}")
        ledger.append([number, family, code, row["name"], disposition, status])

    duplicate_groups = defaultdict(list)
    for row in approved:
        duplicate_groups[row["code"]].append(row["row"])
    duplicate_groups = {code: rows for code, rows in duplicate_groups.items() if len(rows) > 1}
    require(
        all(qa["duplicatePublicCodeGroups"].get(code) == rows for code, rows in duplicate_groups.items()),
        "A repeated reference is missing independent audit evidence",
    )
    for relative, original in sorted(copy_assets.items()):
        target = destination / relative
        target.parent.mkdir(parents=True, exist_ok=True)
        shutil.copyfile(original, target)
    with (destination / "row-disposition.csv").open("w", encoding="utf-8", newline="") as handle:
        writer = csv.writer(handle)
        writer.writerow(["Workbook row", "Family", "Public reference", "Name", "Release action", "Audit status"])
        writer.writerows(ledger)
    payload = {
        "version": 1,
        "source_sha256": qa["sourceWorkbookSha256"],
        "counts": dict(Counter(entry[-2] for entry in ledger)),
        "existing_references": covered,
        "repeat_references": duplicate_groups,
        "additions": approved,
    }
    (destination / "catalogue-additions.json").write_text(json.dumps(payload, ensure_ascii=False, indent=2) + "\n", encoding="utf-8")
    print(f"{len(ledger)} rows accounted for: {payload['counts']}; {len(copy_assets)} reviewed images.")


if __name__ == "__main__":
    output = Path(sys.argv[1]).resolve()
    output.mkdir(parents=True, exist_ok=True)
    build(output)
