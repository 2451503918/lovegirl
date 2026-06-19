#!/usr/bin/env python3
"""
Test Gap Analysis Tool
Reviews recent code changes and identifies coverage gaps in test suite.
Focus areas:
- Missing test coverage for new logic paths
- Bug fixes without corresponding test updates
- Core modules and shared utilities
- Complex logic (parsing, concurrency, permission checks, data validation)
- Boundary conditions and edge cases in critical flows
"""

import os
import re
import json
from pathlib import Path
from typing import Dict, List, Set, Tuple

BASE_DIR = Path("/workspace")

# Priority areas for test coverage
PRIORITY_PATTERNS = {
    "data_validation": [
        r"filter_var.*VALIDATE",
        r"preg_match",
        r"intval",
        r"floatval",
        r"htmlspecialchars",
        r"mysqli_prepare",
        r"bind_param",
    ],
    "permission_auth": [
        r"CSRF",
        r"csrf",
        r"auth",
        r"login",
        r"session",
        r"cookie",
        r"token",
    ],
    "input_processing": [
        r"\$_POST",
        r"\$_GET",
        r"\$_REQUEST",
        r"file_get_contents",
        r"json_decode",
        r"parse_url",
    ],
    "error_handling": [
        r"try\s*\{",
        r"catch\s*\(",
        r"throw",
        r"Throwable",
        r"mysqli_\w*_error",
        r"http_response_code",
    ],
    "business_logic": [
        r"INSERT\s+INTO",
        r"UPDATE\s+\w+\s+SET",
        r"SELECT\s+\*\s+FROM",
        r"DELETE\s+FROM",
    ],
}

# Risk keywords indicating complex/risky logic
RISK_KEYWORDS = [
    "xss", "injection", "sql", "auth", "permission", "payment",
    "validat", "sanitiz", "encrypt", "hash", "password", "token",
    "rate.limit", "spam", "flood", "cors", "origin", "csrf",
]


def scan_php_file(filepath: Path) -> Dict:
    """Analyze a PHP file for risk areas and complexity."""
    try:
        content = filepath.read_text(encoding='utf-8', errors='ignore')
    except Exception as e:
        return {"error": str(e)}

    findings = {
        "path": str(filepath.relative_to(BASE_DIR)),
        "lines": len(content.splitlines()),
        "priority_areas": [],
        "risk_keywords": [],
        "functions": [],
        "api_endpoints": [],
        "validation_logic": [],
        "error_paths": [],
    }

    # Detect priority areas
    for area, patterns in PRIORITY_PATTERNS.items():
        for pattern in patterns:
            if re.search(pattern, content, re.IGNORECASE):
                if area not in findings["priority_areas"]:
                    findings["priority_areas"].append(area)

    # Detect risk keywords
    for keyword in RISK_KEYWORDS:
        if re.search(rf'\b{keyword}\b', content, re.IGNORECASE):
            if keyword not in findings["risk_keywords"]:
                findings["risk_keywords"].append(keyword)

    # Extract function names
    functions = re.findall(r'function\s+(\w+)', content)
    findings["functions"] = functions

    # Detect API endpoints (header calls, echo json_encode)
    if re.search(r"header\s*\(\s*['\"]Content-Type:\s*application/json", content):
        findings["api_endpoints"].append("json_response")
    if re.search(r"echo\s+json_encode", content):
        findings["api_endpoints"].append("json_encode")

    # Detect validation logic locations (line numbers)
    for i, line in enumerate(content.splitlines(), 1):
        if any(re.search(p, line, re.IGNORECASE) for patterns in PRIORITY_PATTERNS.values() for p in patterns):
            findings["validation_logic"].append(i)

    # Detect error handling paths
    for i, line in enumerate(content.splitlines(), 1):
        if re.search(r'(exit|die|http_response_code\s*\()', line):
            findings["error_paths"].append(i)

    return findings


def check_existing_coverage(filepath: Path, test_patterns: List[str]) -> bool:
    """Check if a source file has corresponding test coverage."""
    filename = filepath.stem
    extensions = ['.py', '.js', '.ts']

    # Look for test files that might cover this source
    for ext in extensions:
        # Common test patterns
        for pattern in test_patterns:
            test_path = filepath.parent / f"test{ext}"
            if test_path.exists():
                content = test_path.read_text(encoding='utf-8', errors='ignore')
                if filename in content or filepath.name in content:
                    return True
    return False


def find_service_files() -> List[Path]:
    """Find all PHP service/API files."""
    services_dir = BASE_DIR / "services"
    admin_dir = BASE_DIR / "admin"

    files = []
    if services_dir.exists():
        files.extend(services_dir.glob("*.php"))
    if admin_dir.exists():
        # Focus on POST handling files
        for f in admin_dir.glob("*Post.php"):
            files.append(f)
    return files


def analyze_coverage_gaps() -> Dict:
    """Main analysis function to identify coverage gaps."""
    results = {
        "summary": {
            "total_php_files": 0,
            "files_needing_tests": [],
            "high_risk_files": [],
            "api_files_without_tests": [],
        },
        "details": [],
    }

    # Find and analyze all PHP service files
    php_files = list(BASE_DIR.glob("services/*.php")) + list(BASE_DIR.glob("admin/*Post.php"))

    results["summary"]["total_php_files"] = len(php_files)

    # Check for existing test infrastructure
    existing_tests = set()
    for test_file in BASE_DIR.glob("*verify*.py"):
        existing_tests.add(test_file.stem)
    for test_file in BASE_DIR.glob("*check*.py"):
        existing_tests.add(test_file.stem)

    for php_file in sorted(php_files):
        analysis = scan_php_file(php_file)

        if "error" in analysis:
            continue

        # Determine if file needs tests
        needs_test = False
        risk_level = "low"

        # High risk = has multiple priority areas and risk keywords
        if len(analysis["priority_areas"]) >= 2 and len(analysis["risk_keywords"]) >= 2:
            needs_test = True
            risk_level = "high"
        elif len(analysis["priority_areas"]) >= 1 and analysis["api_endpoints"]:
            needs_test = True
            risk_level = "medium"

        if needs_test:
            results["summary"]["files_needing_tests"].append({
                "path": analysis["path"],
                "risk_level": risk_level,
                "priority_areas": analysis["priority_areas"],
                "risk_keywords": analysis["risk_keywords"],
            })

            if risk_level == "high":
                results["summary"]["high_risk_files"].append(analysis["path"])
                results["summary"]["api_files_without_tests"].append(analysis["path"])

        results["details"].append(analysis)

    return results


def generate_test_recommendations(gaps: Dict) -> List[Dict]:
    """Generate specific test recommendations based on gaps."""
    recommendations = []

    for file_info in gaps["summary"]["files_needing_tests"]:
        path = file_info["path"]
        priority_areas = file_info["priority_areas"]
        risk_keywords = file_info["risk_keywords"]

        rec = {
            "file": path,
            "risk_level": file_info["risk_level"],
            "tests_needed": [],
        }

        # Generate specific test recommendations based on priority areas
        if "data_validation" in priority_areas:
            rec["tests_needed"].append({
                "type": "validation",
                "description": "Test input validation: empty values, max length, special characters",
            })

        if "permission_auth" in priority_areas:
            rec["tests_needed"].append({
                "type": "auth",
                "description": "Test authentication/authorization flows, CORS handling",
            })

        if "error_handling" in priority_areas:
            rec["tests_needed"].append({
                "type": "error_handling",
                "description": "Test error responses and edge cases",
            })

        if "business_logic" in priority_areas:
            rec["tests_needed"].append({
                "type": "business_logic",
                "description": "Test CRUD operations and data integrity",
            })

        if "input_processing" in priority_areas:
            rec["tests_needed"].append({
                "type": "input_processing",
                "description": "Test parameter parsing and data transformation",
            })

        recommendations.append(rec)

    return recommendations


def main():
    print("=" * 60)
    print("Test Gap Analysis Report")
    print("=" * 60)

    gaps = analyze_coverage_gaps()

    print(f"\nTotal PHP service files analyzed: {gaps['summary']['total_php_files']}")
    print(f"Files needing tests: {len(gaps['summary']['files_needing_tests'])}")
    print(f"High-risk files: {len(gaps['summary']['high_risk_files'])}")

    if gaps["summary"]["high_risk_files"]:
        print("\n⚠️  HIGH-RISK FILES (Prioritized for test coverage):")
        for f in gaps["summary"]["high_risk_files"]:
            print(f"  - {f}")

    if gaps["summary"]["files_needing_tests"]:
        print("\n📋 FILES NEEDING TEST COVERAGE:")
        for f in gaps["summary"]["files_needing_tests"]:
            risk_icon = "🔴" if f["risk_level"] == "high" else "🟡"
            print(f"  {risk_icon} [{f['risk_level'].upper()}] {f['path']}")
            print(f"      Priority: {', '.join(f['priority_areas'])}")
            print(f"      Risk keywords: {', '.join(f['risk_keywords'][:5])}")

    # Generate recommendations
    recommendations = generate_test_recommendations(gaps)

    print("\n" + "=" * 60)
    print("TEST RECOMMENDATIONS")
    print("=" * 60)

    for rec in recommendations:
        if rec["risk_level"] == "high":
            print(f"\n📁 {rec['file']}")
            for test in rec["tests_needed"]:
                print(f"   → {test['type']}: {test['description']}")

    # Save results to JSON for tooling
    output_file = BASE_DIR / "test_gap_analysis.json"
    with open(output_file, 'w', encoding='utf-8') as f:
        json.dump({
            "gaps": gaps,
            "recommendations": recommendations,
        }, f, ensure_ascii=False, indent=2)
    print(f"\n📄 Detailed results saved to: {output_file}")

    return gaps


if __name__ == "__main__":
    main()