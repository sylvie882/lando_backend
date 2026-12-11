#!/usr/bin/env python3
"""Remove an image background locally with rembg and the explicitly selected model."""

import sys
from pathlib import Path

from rembg import new_session, remove


def main() -> int:
    if len(sys.argv) != 4:
        print("Usage: remove_background.py INPUT OUTPUT MODEL", file=sys.stderr)
        return 2

    source = Path(sys.argv[1])
    destination = Path(sys.argv[2])
    model_name = sys.argv[3]

    if not source.is_file():
        print("Input image does not exist.", file=sys.stderr)
        return 2

    session = new_session(model_name)
    result = remove(source.read_bytes(), session=session)
    if not isinstance(result, bytes) or not result.startswith(bytes([137, 80, 78, 71, 13, 10, 26, 10])):
        print("rembg did not return a valid PNG.", file=sys.stderr)
        return 1

    destination.write_bytes(result)
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
