# Report: Junction 1.0.0

`krafty-sprouts/junction` sends a Teme site's events, signed, to Make, Zapier, n8n, Pipedream or any webhook address. It needs developer kit 1.30 or later.

## Run the tests

From this folder, inside a Teme site's `workshop/plugins/`, with a `junction_test` database on port 5432:

```powershell
php ..\..\..\vendor\bin\pest --configuration=phpunit.xml
```

No test touches a real address or a real secret.

## Not checked yet

Junction hasn't been enabled on a real site or read in a browser, and the paused notice's email and button are unchecked. ROADMAP.md lists these tasks.

## Files

FEATURES.md (what is built), ROADMAP.md (what is left), DECISIONS.md (why), FINDINGS.md (gaps in Teme).
