"""Refresh the bundled regency/city names; never called by web requests."""

import concurrent.futures
import datetime
import json
from pathlib import Path
import urllib.request


def fetch(url):
    request = urllib.request.Request(url, headers={"User-Agent": "sibansos-study-cities"})
    with urllib.request.urlopen(request, timeout=30) as response:
        return json.load(response)


def main():
    revision = fetch("https://api.github.com/repos/emsifa/api-wilayah-indonesia/commits/gh-pages")["sha"]
    base = f"https://raw.githubusercontent.com/emsifa/api-wilayah-indonesia/{revision}/v2"
    provinces = fetch(f"{base}/provinces.json")["data"]

    def regencies(province):
        payload = fetch(f"{base}/regencies/{province['id']}.json")
        return [
            {"id": item["id"], "name": item["name"], "province": province["name"]}
            for item in payload["data"]
        ]

    with concurrent.futures.ThreadPoolExecutor(max_workers=6) as pool:
        rows = [row for group in pool.map(regencies, provinces) for row in group]
    assert len(provinces) >= 38, "Incomplete provinces; existing file was not changed."
    assert len(rows) >= 514 and len({row["id"] for row in rows}) == len(rows), "Incomplete/duplicate cities."
    assert all(row["name"] and row["province"] for row in rows)
    output = {
        "source": "https://github.com/emsifa/api-wilayah-indonesia",
        "revision": revision,
        "retrieved_at": datetime.datetime.now(datetime.timezone.utc).isoformat(),
        "province_count": len(provinces),
        "data": sorted(rows, key=lambda row: (row["province"], row["name"])),
    }
    target = Path(__file__).resolve().parents[1] / "resources/data/indonesia-regencies.json"
    target.parent.mkdir(parents=True, exist_ok=True)
    target.write_text(json.dumps(output, ensure_ascii=False, indent=2) + "\n", encoding="utf-8")
    print(f"Saved {len(rows)} regencies/cities across {len(provinces)} provinces; revision {revision}.")


if __name__ == "__main__":
    main()
