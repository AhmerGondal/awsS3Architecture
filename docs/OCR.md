# OCR (Optional)

The explorer can surface OCR text **hints** if a JSON file named `payload.ocr.json` is present in a folder.

- Location: `<company>/Leases/<folder>/payload.ocr.json`
- Shape:
```json
{ "text": "all lower-case text indexed for quick searching" }
```

> The frontend helper `folderOcrText(prefix)` reads and returns `.text` (lowercased). Keep this file **private** if it contains sensitive content.
