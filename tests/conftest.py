#!/usr/bin/env python3
"""
Pytest configuration for test_coverage_gaps.py
"""
import pytest

# Configure pytest-asyncio
pytest_plugins = ('pytest_asyncio',)

def pytest_configure(config):
    config.addinivalue_line(
        "markers", "asyncio: mark test as async"
    )
