# Security Notes

- Enforce authentication/authorization in `backend/php/api/files.php::validateToken()`.
- Restrict object keys to `<company>/Leases/...` only.
- Prefer IAM roles over long-lived access keys.
- Use short presigned TTLs (5–10 minutes).
- Enable S3 server-side encryption and access logs.
- Apply strict CORS to trusted origins and HTTPS end-to-end.
