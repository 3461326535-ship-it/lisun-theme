#!/usr/bin/env python3
"""Capture the two LISUN demo sites across desktop, tablet and mobile.

The script is deliberately data-driven and saves every screenshot plus a JSON
manifest and a concise Markdown report.  Detail and taxonomy samples are
discovered from each archive at runtime so that the audit remains useful when
the published content changes.

Run from the theme directory (PowerShell):
  $env:PYTHONPATH = 'tools\\_pydeps'
  & 'C:\\Users\\Administrator\\.cache\\codex-runtimes\\codex-primary-runtime\\dependencies\\python\\python.exe' tools\\capture_site_matrix.py
"""

from __future__ import annotations

import argparse
import json
import re
import sys
from dataclasses import dataclass
from datetime import datetime
from pathlib import Path
from urllib.parse import urljoin, urlparse

from playwright.sync_api import Browser, Page, sync_playwright


ROOT = Path(__file__).resolve().parents[1]
DEFAULT_OUTPUT = ROOT / "artifacts" / "site-screenshot-audit"
CHROME_CANDIDATES = (
    Path(r"C:\Program Files\Google\Chrome\Application\chrome.exe"),
    Path(r"C:\Program Files (x86)\Google\Chrome\Application\chrome.exe"),
)


@dataclass(frozen=True)
class Viewport:
    name: str
    width: int
    height: int
    device_scale_factor: float = 1
    is_mobile: bool = False


VIEWPORTS = (
    Viewport("desktop", 1440, 1100),
    Viewport("tablet", 1024, 1366),
    Viewport("mobile", 393, 852, 2, True),
)


@dataclass(frozen=True)
class Site:
    language: str
    base_url: str
    paths: dict[str, str]


SITES = (
    Site(
        "zh",
        "https://demo.lisungroup.cn",
        {
            "home": "/",
            "products_archive": "/products/",
            "products_term": "/products/goniophotometer/",
            "products_detail": "/products/695.html",
            "cases_archive": "/cases/",
            "cases_detail": "/cases/",
            "standards_archive": "/standards/",
            "standards_term": "/standards/iec/",
            "standards_detail": "/standards/12226.html",
            "applications_archive": "/applications/",
            "applications_detail": "/applications/2394.html",
            "news_archive": "/news/",
            "news_detail": "/news/",
            "about": "/about-us.html",
            "contact": "/contact-us.html",
            "catalog": "/e-catalog.html",
            "not_found": "/__screenshot-audit-not-found__",
            "search": "/search/111",
        },
    ),
    Site(
        "en",
        "https://demo1.lisungroup.com",
        {
            "home": "/",
            "products_archive": "/products/",
            "products_term": "/products/goniophotometer/",
            "products_detail": "/products/goniophotometer/lm-79-moving-detector-goniophotometer.html",
            "cases_archive": "/cases/",
            "cases_detail": "/cases/",
            "standards_archive": "/standards/",
            "standards_term": "/standards/iec-international-electrotechnical-commission/",
            "standards_detail": "/standards/iec-60598-1-edition-9-luminaires-part-1-general-requirements-and-tests.html",
            "applications_archive": "/applications/",
            "applications_detail": "/applications/lm-79-and-lm-80-test-solutions.html",
            "news_archive": "/news/",
            "news_detail": "/news/",
            "about": "/about-us.html",
            "contact": "/contact-us.html",
            "catalog": "/e-catalog.html",
            "not_found": "/__screenshot-audit-not-found__",
            "search": "/search/111",
        },
    ),
)


def slug(value: str) -> str:
    return re.sub(r"[^a-z0-9]+", "-", value.lower()).strip("-")


def find_chrome() -> str:
    for candidate in CHROME_CANDIDATES:
        if candidate.exists():
            return str(candidate)
    raise FileNotFoundError("Google Chrome was not found. Set --chrome-path to its executable.")


def absolute(site: Site, path_or_url: str) -> str:
    return path_or_url if path_or_url.startswith("http") else urljoin(site.base_url, path_or_url)


def same_site(site: Site, href: str) -> bool:
    parsed = urlparse(href)
    return not parsed.netloc or parsed.netloc == urlparse(site.base_url).netloc


def discover_href(page: Page, site: Site, archive_url: str, kind: str) -> str | None:
    """Choose a stable first internal target from the rendered archive."""
    hrefs = page.locator("a[href]").evaluate_all("""
        links => links.map(link => ({href: link.href, text: (link.innerText || '').trim()}))
    """)
    archive_path = urlparse(archive_url).path.rstrip("/") + "/"
    candidates: list[str] = []
    for link in hrefs:
        href = link["href"]
        parsed = urlparse(href)
        if (
            not same_site(site, href)
            or parsed.path.rstrip("/") + "/" == archive_path
            or not parsed.path.startswith(archive_path)
        ):
            continue
        if parsed.path in ("/", "") or parsed.path.endswith(".pdf"):
            continue
        if kind == "term":
            # Archive taxonomy links are directories.  Prefer them before posts.
            if parsed.path.endswith("/") and len([part for part in parsed.path.split("/") if part]) >= 2:
                candidates.append(href)
        else:
            # Content details normally use .html permalinks on both demo sites.
            if parsed.path.endswith(".html"):
                candidates.append(href)
    return candidates[0] if candidates else None


def resolve_pages(page: Page, site: Site) -> list[dict[str, str]]:
    """Resolve archive-derived samples while retaining fixed paths as fallbacks."""
    paths = site.paths
    pages: list[dict[str, str]] = [
        {"key": "home", "url": absolute(site, paths["home"]), "source": "fixed"},
        {"key": "products_archive", "url": absolute(site, paths["products_archive"]), "source": "fixed"},
        {"key": "products_term", "url": absolute(site, paths["products_term"]), "source": "fixed"},
        {"key": "products_detail", "url": absolute(site, paths["products_detail"]), "source": "fixed"},
        {"key": "cases_archive", "url": absolute(site, paths["cases_archive"]), "source": "fixed"},
        {"key": "cases_detail", "url": absolute(site, paths["cases_detail"]), "source": "fallback"},
        {"key": "standards_archive", "url": absolute(site, paths["standards_archive"]), "source": "fixed"},
        {"key": "standards_term", "url": absolute(site, paths["standards_term"]), "source": "fixed"},
        {"key": "standards_detail", "url": absolute(site, paths["standards_detail"]), "source": "fixed"},
        {"key": "applications_archive", "url": absolute(site, paths["applications_archive"]), "source": "fixed"},
        {"key": "applications_detail", "url": absolute(site, paths["applications_detail"]), "source": "fixed"},
        {"key": "news_archive", "url": absolute(site, paths["news_archive"]), "source": "fixed"},
        {"key": "news_detail", "url": absolute(site, paths["news_detail"]), "source": "fallback"},
        {"key": "about", "url": absolute(site, paths["about"]), "source": "fixed"},
        {"key": "contact", "url": absolute(site, paths["contact"]), "source": "fixed"},
        {"key": "catalog", "url": absolute(site, paths["catalog"]), "source": "fixed"},
        {"key": "not_found", "url": absolute(site, paths["not_found"]), "source": "fixed"},
        {"key": "search", "url": absolute(site, paths["search"]), "source": "fixed"},
    ]
    lookup = {item["key"]: item for item in pages}
    for archive_key, term_key, detail_key in (
        ("products_archive", "products_term", "products_detail"),
        ("cases_archive", None, "cases_detail"),
        ("standards_archive", "standards_term", "standards_detail"),
        ("applications_archive", None, "applications_detail"),
        ("news_archive", None, "news_detail"),
    ):
        archive = lookup[archive_key]
        try:
            page.goto(archive["url"], wait_until="domcontentloaded", timeout=45_000)
            page.wait_for_timeout(700)
            for key, kind in ((term_key, "term"), (detail_key, "detail")):
                if not key:
                    continue
                discovered = discover_href(page, site, archive["url"], kind)
                # Explicit paths are curated audit targets. Runtime discovery is
                # only permitted for pages with no stable path yet; otherwise a
                # footer/header link can silently replace the intended page.
                if discovered and lookup[key]["source"] == "fallback":
                    lookup[key].update(url=discovered, source="discovered")
        except Exception as exc:  # archive still gets independently recorded later
            archive["discovery_error"] = str(exc)
    return pages


def capture(browser: Browser, site: Site, output_dir: Path, only_pages: set[str] | None = None) -> list[dict]:
    resolver_context = browser.new_context(viewport={"width": 1440, "height": 1100}, ignore_https_errors=True)
    resolver_page = resolver_context.new_page()
    pages = resolve_pages(resolver_page, site)
    if only_pages:
        pages = [target for target in pages if target["key"] in only_pages]
    resolver_context.close()

    records: list[dict] = []
    for viewport in VIEWPORTS:
        context = browser.new_context(
            viewport={"width": viewport.width, "height": viewport.height},
            device_scale_factor=viewport.device_scale_factor,
            is_mobile=viewport.is_mobile,
            has_touch=viewport.is_mobile,
            ignore_https_errors=True,
        )
        page = context.new_page()
        for target in pages:
            relative_image = Path(site.language) / viewport.name / f"{target['key']}.png"
            image_path = output_dir / relative_image
            image_path.parent.mkdir(parents=True, exist_ok=True)
            record = {
                "language": site.language,
                "viewport": viewport.name,
                "page": target["key"],
                "source": target["source"],
                "requested_url": target["url"],
                "screenshot": relative_image.as_posix(),
                "status": "pending",
            }
            try:
                response = page.goto(target["url"], wait_until="domcontentloaded", timeout=60_000)
                page.wait_for_timeout(1200)
                page.screenshot(path=str(image_path), full_page=True, timeout=60_000)
                record.update(
                    status="ok",
                    response_status=response.status if response else None,
                    final_url=page.url,
                    title=page.title(),
                )
                if response and response.status >= 400 and target["key"] != "not_found":
                    record.update(status="error", error=f"Unexpected HTTP {response.status}")
            except Exception as exc:
                record.update(status="error", error=f"{type(exc).__name__}: {exc}")
                try:
                    page.screenshot(path=str(image_path), full_page=True, timeout=20_000)
                except Exception:
                    pass
            records.append(record)
            print(f"[{record['status'].upper():5}] {site.language}/{viewport.name}/{target['key']}", flush=True)
        context.close()
    return records


def write_report(output_dir: Path, records: list[dict]) -> None:
    (output_dir / "manifest.json").write_text(json.dumps(records, ensure_ascii=False, indent=2), encoding="utf-8")
    successful = sum(record["status"] == "ok" for record in records)
    lines = [
        "# LISUN demo screenshot audit",
        "",
        f"- Generated: {datetime.now().astimezone().isoformat(timespec='seconds')}",
        f"- Captures: {successful}/{len(records)} successful",
        "- Sites: Chinese demo (`demo.lisungroup.cn`) and English demo (`demo1.lisungroup.com`)",
        "- Viewports: desktop 1440×1100, tablet 1024×1366, mobile 393×852",
        "",
        "| Language | Viewport | Page | Source | HTTP | Screenshot |",
        "| --- | --- | --- | --- | ---: | --- |",
    ]
    for record in records:
        status = record.get("response_status", record["status"])
        image = record["screenshot"] if (output_dir / record["screenshot"]).exists() else "—"
        lines.append(f"| {record['language']} | {record['viewport']} | {record['page']} | {record['source']} | {status} | {image} |")
    errors = [record for record in records if record["status"] != "ok"]
    if errors:
        lines.extend(["", "## Errors", ""])
        lines.extend(f"- `{record['language']}/{record['viewport']}/{record['page']}`: {record.get('error', 'unknown error')}" for record in errors)
    (output_dir / "report.md").write_text("\n".join(lines) + "\n", encoding="utf-8")

    # Keep a compact, human-readable record of the actual URL used for each
    # logical page. The manifest contains one record per viewport, which is
    # useful for automation but cumbersome when checking a route by hand.
    unique_pages: dict[tuple[str, str], dict] = {}
    for record in records:
        unique_pages.setdefault((record["language"], record["page"]), record)
    url_lines = [
        "# Screenshot page URL list",
        "",
        "This is the URL actually captured for each page. `not_found` is the intentional 404 test page.",
        "",
        "| Language | Page | Captured URL | Source | HTTP |",
        "| --- | --- | --- | --- | ---: |",
    ]
    for language, page in sorted(unique_pages):
        record = unique_pages[(language, page)]
        url = record.get("final_url") or record["requested_url"]
        status = record.get("response_status", record["status"])
        url_lines.append(f"| {language} | {page} | {url} | {record['source']} | {status} |")
    (output_dir / "page-urls.md").write_text("\n".join(url_lines) + "\n", encoding="utf-8")


def main() -> int:
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--output", type=Path, default=None, help="Output directory (default: timestamped directory under artifacts).")
    parser.add_argument("--chrome-path", default=None, help="Chrome executable; defaults to the standard Windows installation.")
    parser.add_argument("--pages", default="", help="Optional comma-separated page keys, for example: about,contact.")
    args = parser.parse_args()
    timestamp = datetime.now().strftime("%Y%m%d-%H%M%S")
    output_dir = args.output or DEFAULT_OUTPUT / timestamp
    output_dir.mkdir(parents=True, exist_ok=True)
    chrome_path = args.chrome_path or find_chrome()
    only_pages = {item.strip() for item in args.pages.split(",") if item.strip()} or None

    with sync_playwright() as playwright:
        browser = playwright.chromium.launch(headless=True, executable_path=chrome_path, args=["--disable-gpu"])
        try:
            records = [record for site in SITES for record in capture(browser, site, output_dir, only_pages)]
        finally:
            browser.close()
    write_report(output_dir, records)
    print(f"\nCompleted {sum(r['status'] == 'ok' for r in records)}/{len(records)} captures: {output_dir}")
    return 0 if all(record["status"] == "ok" for record in records) else 2


if __name__ == "__main__":
    sys.exit(main())
