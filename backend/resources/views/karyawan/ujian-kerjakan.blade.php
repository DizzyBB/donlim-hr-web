@extends('layouts.layouts-karyawan')

@section('title', $hasilUjian->ujian->nama_ujian)
@section('hide_topbar', '1')

@push('styles')
<style>
    .exam-card{ background:var(--panel); border-radius:20px; overflow:hidden; box-shadow:0 12px 32px rgba(15,36,56,.18); }
    .exam-head{ background:var(--navy-2); color:#f6efe4; padding:1.5rem 1.75rem; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:1rem; }
    .eyebrow{ color:#d9825b; font-size:.72rem; letter-spacing:.14em; font-weight:600; text-transform:uppercase; }
    .exam-head h1{ font-size:1.5rem; font-weight:700; margin:.15rem 0 .1rem; }
    .head-stats{ display:flex; align-items:center; gap:1.75rem; }
    .head-stats .label{ font-size:.68rem; letter-spacing:.12em; color:#aab6c5; text-transform:uppercase; }
    .head-stats .value{ font-size:1.25rem; font-weight:700; font-variant-numeric:tabular-nums; }
    .head-stats .timer{ font-size:1.9rem; }
    .timer.danger{ color:#ff8a7a; }

    .exam-body{ display:flex; min-height:520px; }
    .exam-nav{ width:290px; flex:0 0 290px; background:#faf6ee; border-right:1px solid #ebe4d6; padding:1.25rem; }
    .nav-grid{ display:grid; grid-template-columns:repeat(5, 1fr); gap:.5rem; }
    .nav-btn{ aspect-ratio:1; border:1px solid var(--line); background:#fff; border-radius:8px; font-weight:600; font-size:.9rem; padding:0; transition:all 0.15s ease; cursor:pointer; }
    .nav-btn:hover{ border-color:var(--navy); transform:scale(1.05); }
    .nav-btn.answered{ background:#e3f1ea; border-color:#7fb69a; color:#275b42; font-weight:bold; }
    .nav-btn.current{ background:var(--navy); color:#fff !important; border-color:var(--navy); box-shadow:0 0 0 2px var(--copper); }

    .exam-main{ flex:1; padding:1.75rem 2.25rem; min-width:0; }
    .q-kicker{ color:var(--copper); font-size:.82rem; letter-spacing:.08em; text-transform:uppercase; font-weight:600; }
    .q-text{ font-size:1.45rem; font-weight:700; margin:.5rem 0 1.25rem; white-space:pre-wrap; overflow-wrap:anywhere; line-height:1.4; color:var(--navy-2); }

    .opsi{ display:flex; align-items:center; gap:.85rem; padding:.9rem 1.15rem; border:1.5px solid var(--line); border-radius:12px; background:#fff; margin-bottom:.75rem; cursor:pointer; transition:all .15s ease; user-select:none; }
    .opsi:hover{ border-color:var(--navy); background:#fcfbf9; }
    .opsi.terpilih{ border-color:var(--navy); background:#edf3f9; box-shadow:0 2px 8px rgba(23,50,79,0.08); font-weight:500; }
    .opsi .huruf{ font-weight:700; color:var(--copper); width:1.5rem; flex:0 0 1.5rem; font-size:1.1rem; }
    .opsi .teks{ overflow-wrap:anywhere; }

    @media (max-width: 767.98px){
        .exam-body{ flex-direction:column; }
        .exam-nav{ width:100%; flex:0 0 auto; border-right:0; border-bottom:1px solid #ebe4d6; }
        .exam-main{ padding:1.25rem; }
        .head-stats{ gap:1rem; }
        .head-stats .timer{ font-size:1.5rem; }
    }
</style>
@endpush

@section('content')
    <livewire:karyawan.pengerjaan-ujian :hasil-ujian="$hasilUjian" />
@endsection
