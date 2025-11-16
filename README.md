# S3 File Explorer + OCR — Portfolio Repo (Sanitized)

A modern, tenant‑aware **S3 file explorer** with drag‑and‑drop uploads, recursive folder deletes, rich previews (PDF, Office, images), and **optional OCR text hints**. This repository includes:

- A **frontend React app** (`frontend/`) with a polished modal explorer component
- A **sanitized PHP API** (`backend/php/api/files.php`) that issues presigned URLs and lists objects safely
- A lightweight **portfolio site** (`portfolio/`) you can publish to GitHub Pages
- Step‑by‑step setup, security notes, and anonymized configuration via `.env.example`

> **Why sanitized?** All environment‑specific domains, account names, and secrets have been removed. You supply them through `.env` files or deployment variables. No production secrets are present in this repo.

---

## ✨ Feature Highlights

- **Per‑tenant S3 roots** (e.g., `<subdomain>/Leases/...`) with automatic subdomain detection
- **Drag & drop uploads** with **presigned PUT**
- **Recursive folder delete** using controlled concurrency on the backend
- **File previews**: images, PDFs (zoomable), Office docs (via online viewer)
- **Search, sorting, grid/list views**, and persistent view preference
- **Transparent auth**: forwards `?token=` and `company=<subdomain>` automatically
- **Optional OCR hinting**: looks for `<folder>/payload.ocr.json` and surfaces `.text`

Frontend behaviors are based on `ExplorerModal` and `FileManager` helpers. fileciteturn0file0 fileciteturn0file1

---

## 🧱 Architecture

```
[ React (Vite + Tailwind) ]  ── calls ──>  [/api/files.php (PHP)]
       |                                         |
  ExplorerModal.jsx                         AWS SDK (S3)
  FileManager.js                       (presigned GET/PUT, list, delete)
       |                                         |
   optional OCR                          S3 bucket  (objects under
   folderOcrText()                               <company>/Leases/... )
```

- **Key path discipline:** all keys live under `<company>/Leases/...` to isolate tenants.
- **Signed operations:** the backend never exposes write credentials; it only mints short‑lived URLs.
- **OCR (optional):** a folder‑level `payload.ocr.json` can contain `{ "text": "..." }` to enable quick search hints.

---

## 🚀 Quick Start

### 1) Frontend
```bash
cd frontend
cp .env.example .env.local     # set VITE_API_ENDPOINT if using a custom host path
npm install
npm run dev
```

Open the demo at http://localhost:5173 and click **“Open Explorer”**.

### 2) Backend (PHP)
```bash
cd backend/php
cp .env.example .env           # fill S3 bucket/region + credentials or role
composer install               # installs aws/aws-sdk-php
php -S 127.0.0.1:8080 -t .
```

Set the frontend `VITE_API_ENDPOINT` to `http://127.0.0.1:8080/api/files.php` or proxy via Vite.

> **Tip:** On AWS or another host, run PHP behind HTTPS and enable CORS for your frontend origin.

---

## 🔐 Security & Anonymization

- **No hardcoded domains or secrets.** The API endpoint comes from env (`VITE_API_ENDPOINT`) or defaults to `/api/files.php`.
- **Tenant scoping**: All actions are restricted to keys inside `{company}/Leases/`.
- **Input hardening**: `company` is normalized to `[A-Za-z0-9_-]+`, keys are validated to prevent traversal.
- **Tokens**: Any `?token=` passed by the current URL is forwarded; the backend has a placeholder `validateToken()` you should implement for your auth provider (Cognito, OAuth, etc.).
- **CORS**: Example rules are provided in `docs/S3-CORS.md`.
- **OCR**: If you store `payload.ocr.json`, ensure it contains only **non‑sensitive** extracted text or keep it private.

---

## 📦 Contents

- `frontend/` — Vite + React app with Tailwind, including **ExplorerModal** and FileManager helpers
- `backend/php/api/files.php` — minimal, sanitized PHP endpoint for S3 presign/list/delete
- `portfolio/` — static marketing page showcasing features and screenshots (placeholders)
- `docs/` — deployment notes, S3 CORS example, and OCR payload sample
- `.env.example` files — **never commit real secrets**

---

## 📝 License

MIT — see `LICENSE`.

---

## 🙋 FAQ

**Why PHP for the API?** It’s tiny and ubiquitous. Swap in Node/Go if preferred; keep the same contract.

**What about OCR?** This UI only **reads** an optional `payload.ocr.json` placed in a folder. Full OCR ingestion (Textract, Tesseract, etc.) is out of scope here but covered conceptually in `docs/OCR.md`.

**Production hardening?** Turn on HTTPS, proper auth, strict CORS, object‑level encryption, server‑side access logs, and short presign TTLs. See `docs/SECURITY.md`.
