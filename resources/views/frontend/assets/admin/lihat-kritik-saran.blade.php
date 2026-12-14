@extends('layouts.dashboard-staf')

@section('html-lang', 'id')

@section('head')
<meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lihat Kritik &amp; Saran | BEMP Ilmu Komputer</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/frontend/style.css">
    <style>
        #aduan-editor {
            width: min(480px, 90vw);
            max-width: none;
            max-height: 90vh;
            margin: auto;
            padding: 24px;
            border: 0;
            border-radius: 12px;
            color: var(--text);
            box-shadow: 0 16px 48px rgb(0 0 0 / 20%);
        }

        #aduan-editor::backdrop {
            background: rgb(0 0 0 / 55%);
        }

        #aduan-editor form {
            display: grid;
            gap: 16px;
        }

        #aduan-editor h3 {
            font-size: 1.25rem;
        }

        #aduan-editor .form-group {
            gap: 6px;
            margin: 0;
        }

        #aduan-editor label {
            margin: 0;
            font-size: 0.875rem;
            font-weight: 700;
        }

        #aduan-editor :is(select, textarea) {
            font-size: 0.875rem;
        }

        #aduan-editor-info:empty {
            position: absolute;
        }

        #aduan-editor .aduan-editor-actions {
            display: flex;
            flex-wrap: wrap;
            justify-content: flex-end;
            gap: 8px;
        }

        #aduan-editor .aduan-editor-actions button {
            min-height: 40px;
            padding: 8px 16px;
            font-size: 0.875rem;
            font-weight: 600;
        }
    </style>
@endsection

@section('body-attributes')
class="staf-page"
@endsection

@section('header')
<x-frontend.dashboard-header logo-alt="Logo BEMP Ilmu Komputer" />
@endsection

@section('content')
<div class="staf-layout">
<x-frontend.dashboard-sidebar active="feedback" />
<main class="staf-workspace">
<section class="staf-page-heading"><h1>Lihat Kritik &amp; Saran</h1><p>Beranda › Dashboard › Lihat Kritik &amp; Saran</p></section>
<section class="staf-page-content">
<div class="staf-section-heading">
    <h2>Kritik &amp; Saran</h2>
</div>
<p id="aduan-admin-info" role="status">Memuat aduan...</p>
<div id="aduan-panel" hidden>
<div class="staf-toolbar">
    <div class="staf-filters" id="aduan-kategori" role="group" aria-label="Filter kategori">
        <button type="button" class="staf-chip active" data-kategori="" aria-pressed="true">Semua</button>
        <button type="button" class="staf-chip" data-kategori="KRITIK" aria-pressed="false">Kritik</button>
        <button type="button" class="staf-chip" data-kategori="SARAN" aria-pressed="false">Saran</button>
        <button type="button" class="staf-chip" data-kategori="MASUKAN" aria-pressed="false">Masukan</button>
        <button type="button" class="staf-chip" data-kategori="LAINNYA" aria-pressed="false">Lainnya</button>
    </div>
    <label for="aduan-status-filter">Status</label>
    <select id="aduan-status-filter">
        <option value="">Semua status</option>
        <option value="masuk">Masuk</option>
        <option value="diproses">Diproses</option>
        <option value="selesai">Selesai</option>
    </select>
</div>
<div class="staf-table-wrap">
<table class="staf-table">
<thead><tr><th>Tanggal</th><th>Kategori</th><th>Nama</th><th>Pesan</th><th>Status</th><th>Aksi</th></tr></thead>
<tbody id="aduan-rows"></tbody></table></div>
<dialog id="aduan-editor" aria-labelledby="aduan-editor-title">
    <form id="aduan-editor-form">
        <h3 id="aduan-editor-title">Edit aduan</h3>
        <div class="form-group">
            <label for="aduan-status">Status</label>
            <select id="aduan-status" name="status" required>
                <option value="masuk">Masuk</option>
                <option value="diproses">Diproses</option>
                <option value="selesai">Selesai</option>
            </select>
        </div>
        <div class="form-group">
            <label for="aduan-tanggapan">Tanggapan</label>
            <textarea id="aduan-tanggapan" name="tanggapan" rows="4"></textarea>
        </div>
        <p id="aduan-editor-info" role="status"></p>
        <div class="aduan-editor-actions">
            <button type="button" id="aduan-editor-cancel" class="staf-outline-btn">Batal</button>
            <button type="submit" class="staf-primary-btn">Simpan</button>
        </div>
    </form>
</dialog>
</div>
</section>
</main>
</div>
@endsection

@section('scripts')
    <script src="/frontend/js/aduan-admin.js" defer></script>
@endsection
