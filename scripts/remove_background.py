#!/usr/bin/env python3
"""Local rembg worker. Batch mode loads the ONNX model once for many images."""

import os
for variable in ("OPENBLAS_NUM_THREADS", "OMP_NUM_THREADS", "MKL_NUM_THREADS",
                 "NUMBA_NUM_THREADS", "NUMEXPR_NUM_THREADS"):
    os.environ[variable] = "1"

import json
import sys
from pathlib import Path
from rembg import new_session, remove

PNG_SIGNATURE = bytes([137, 80, 78, 71, 13, 10, 26, 10])


def process_one(source: Path, destination: Path, session) -> None:
    if not source.is_file():
        raise FileNotFoundError("Input image does not exist.")
    result = remove(source.read_bytes(), session=session)
    if not isinstance(result, bytes) or not result.startswith(PNG_SIGNATURE):
        raise RuntimeError("rembg did not return a valid PNG.")
    destination.write_bytes(result)


def batch(manifest_path: Path, model_name: str) -> int:
    jobs = json.loads(manifest_path.read_text())
    results = []
    session = new_session(model_name)
    for job in jobs:
        item = {"key": job["key"], "output": job.get("output", ""), "ok": False}
        try:
            if job.get("error"):
                raise RuntimeError(job["error"])
            process_one(Path(job["input"]), Path(job["output"]), session)
            item["ok"] = True
        except Exception as exc:
            item["error"] = str(exc)
        results.append(item)
    print(json.dumps(results))
    return 0


def main() -> int:
    if len(sys.argv) == 4 and sys.argv[1] == "--batch":
        return batch(Path(sys.argv[2]), sys.argv[3])
    if len(sys.argv) != 4:
        print("Usage: remove_background.py INPUT OUTPUT MODEL | --batch MANIFEST MODEL", file=sys.stderr)
        return 2
    try:
        session = new_session(sys.argv[3])
        process_one(Path(sys.argv[1]), Path(sys.argv[2]), session)
        return 0
    except Exception as exc:
        print(str(exc), file=sys.stderr)
        return 1


if __name__ == "__main__":
    raise SystemExit(main())
