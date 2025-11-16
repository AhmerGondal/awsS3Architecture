import React, { useState } from "react";
import ExplorerModal from "./components/ExplorerModal.jsx";

export default function App() {
  const [open, setOpen] = useState(false);
  return (
    <div className="min-h-screen bg-slate-900 text-slate-100 grid place-items-center p-6">
      <div className="max-w-xl text-center">
        <h1 className="text-3xl font-semibold mb-2">S3 File Explorer + OCR</h1>
        <p className="text-slate-400 mb-6">Demo modal explorer. API endpoint is configurable via <code>VITE_API_ENDPOINT</code>.</p>
        <button
          onClick={() => setOpen(true)}
          className="rounded bg-sky-500 hover:bg-sky-600 text-white px-4 py-2"
        >
          Open Explorer
        </button>
      </div>
      <ExplorerModal open={open} onClose={() => setOpen(false)} theme="dark" />
    </div>
  );
}