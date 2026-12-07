@props([
    'student',
    'latestResult' => null,
    'cumulativeGpa' => null,
    'isPublic' => false,
])

@php
    $testimonialGrade = $latestResult?->overall_grade ?? $student->grade;
    $testimonialGpa = $cumulativeGpa ?? $latestResult?->gpa ?? $student->cgpa;

    $branchApp = $student->branch_application
        ?? \App\Models\BranchApplication::query()
            ->where('id', (int) $student->branch_id)
            ->orWhere('username', $student->branch_id)
            ->orWhere('institute_name', $student->branch_id)
            ->orWhere('institute_name', $student->institute_name)
            ->first();

    $headSignatureUrl = $branchApp?->director_signature_path
        ? asset('storage/' . $branchApp->director_signature_path)
        : null;
@endphp

@vite(['resources/css/app.css', 'resources/css/testimonial.css', 'resources/js/app.js'])

<main class="testimonial-screen">
    <h1 class="sr-only">Testimonial for {{ $student->name }}</h1>

    @if (! $isPublic)
    <!-- VIEW TOGGLE (PRINT HIDDEN - ADMIN ONLY) -->
    <div class="print:hidden mb-4 flex flex-wrap items-center justify-center gap-3">
        <div class="inline-flex rounded-2xl bg-slate-900/90 p-1.5 border border-white/20 shadow-2xl backdrop-blur-md">
            <button type="button" data-testimonial-view="full" class="testimonial-view-btn rounded-xl px-4 py-2 text-xs font-bold transition bg-amber-500 text-slate-950 shadow-md">
                🖼️ Full Template
            </button>
            <button type="button" data-testimonial-view="data-only" class="testimonial-view-btn rounded-xl px-4 py-2 text-xs font-bold transition text-slate-300 hover:text-white">
                📝 Data Only
            </button>
        </div>
    </div>
    @endif

    <div class="testimonial-frame">
        <article class="testimonial-document" aria-label="Testimonial for {{ $student->name }}">
            <img class="testimonial-template" src="{{ asset('images/testimonial-template.png') }}" alt="Testimonial Template" crossorigin="anonymous">

            <span class="testimonial-data testimonial-data--student">{{ $student->name }}</span>
            <span class="testimonial-data testimonial-data--father">{{ $student->father_name ?? '—' }}</span>
            <span class="testimonial-data testimonial-data--institute">{{ $student->institute_name ?? $student->branch?->name ?? '—' }}</span>
            <span class="testimonial-data testimonial-data--grade">{{ $testimonialGrade ?? '—' }}</span>
            <span class="testimonial-data testimonial-data--gpa">{{ $testimonialGpa !== null ? number_format((float) $testimonialGpa, 2) : '—' }}</span>
            <span class="testimonial-data testimonial-data--roll">{{ $student->roll_number ?? '—' }}</span>
            <span class="testimonial-data testimonial-data--registration">{{ $student->registration_number ?? '—' }}</span>
            <span class="testimonial-data testimonial-data--session">{{ $latestResult?->session ?? $student->session ?? '—' }}</span>
            <span class="testimonial-data testimonial-data--date">{{ $latestResult?->published_at?->format('d/m/Y') ?? $student->publication_date ?? optional($student->created_at)->format('d/m/Y') }}</span>

            @if ($headSignatureUrl)
                <div class="testimonial-head-signature">
                    <img src="{{ $headSignatureUrl }}" alt="Branch Signature" crossorigin="anonymous">
                </div>
            @endif
        </article>
    </div>

    <!-- PRINT & DOWNLOAD ACTIONS NAVBAR -->
    <nav class="testimonial-actions print:hidden mt-6 flex flex-wrap items-center justify-center gap-3" aria-label="Testimonial actions">
        <button type="button" data-download-pdf class="rounded-xl bg-emerald-600 hover:bg-emerald-700 px-6 py-3 text-xs font-black uppercase tracking-wider text-white shadow-xl transition cursor-pointer active:scale-95 flex items-center gap-2 border border-emerald-500">
            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
            </svg>
            📥 Download PDF (পিডিএফ ডাউনলোড)
        </button>

        @if (! $isPublic)
        <a href="{{ route('super-admin.students.show', $student) }}" class="rounded-xl border border-slate-300 bg-white hover:bg-slate-50 px-6 py-3 text-xs font-black uppercase tracking-wider text-slate-700 transition">
            Back to student
        </a>
        @endif
    </nav>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/html-to-image/1.11.11/html-to-image.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const doc = document.querySelector('.testimonial-document');
            const frame = document.querySelector('.testimonial-frame');
            const viewBtns = document.querySelectorAll('.testimonial-view-btn');
            const studentName = @json($student->name ?? 'Student');
            const cleanName = studentName.replace(/[^a-zA-Z0-9]+/g, '_').replace(/^_+|_+$/g, '') || 'Student';

            let currentMode = 'full';

            function setPrintMode(mode) {
                currentMode = mode === 'data-only' ? 'data-only' : 'full';
                if (currentMode === 'data-only') {
                    doc?.classList.add('print-data-only');
                    frame?.classList.add('print-data-only');
                } else {
                    doc?.classList.remove('print-data-only');
                    frame?.classList.remove('print-data-only');
                }

                viewBtns.forEach(btn => {
                    if (btn.dataset.testimonialView === currentMode) {
                        btn.classList.add('bg-amber-500', 'text-slate-950');
                        btn.classList.remove('text-slate-300');
                    } else {
                        btn.classList.remove('bg-amber-500', 'text-slate-950');
                        btn.classList.add('text-slate-300');
                    }
                });
            }

            async function downloadPDF(btnElement) {
                if (!doc) return;

                const originalHTML = btnElement.innerHTML;
                btnElement.innerHTML = `
                    <svg class="size-4 animate-spin inline-block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                    </svg>
                    <span>PDF ডাউনলোড হচ্ছে...</span>
                `;
                btnElement.disabled = true;

                try {
                    const bgColor = currentMode === 'data-only' ? '#ffffff' : '#ffffe9';
                    const imgData = await window.htmlToImage.toJpeg(doc, {
                        quality: 0.96,
                        pixelRatio: 3,
                        width: doc.offsetWidth,
                        height: doc.offsetHeight,
                        backgroundColor: bgColor,
                        cacheBust: true
                    });

                    const jsPDFConstructor = window.jspdf?.jsPDF || window.jsPDF;
                    const pdf = new jsPDFConstructor({
                        orientation: 'landscape',
                        unit: 'mm',
                        format: 'a4',
                        compress: true
                    });

                    pdf.addImage(imgData, 'JPEG', 0, 0, 297, 210, undefined, 'FAST');
                    pdf.save(`Testimonial_${cleanName}_${currentMode}.pdf`);
                } catch (err) {
                    console.error('Testimonial PDF error:', err);
                    alert('PDF তৈরি করতে সমস্যা হয়েছে। অনুগ্রহ করে আবার চেষ্টা করুন।');
                } finally {
                    btnElement.innerHTML = originalHTML;
                    btnElement.disabled = false;
                }
            }

            document.querySelectorAll('[data-testimonial-view]').forEach(btn => {
                btn.addEventListener('click', function () {
                    setPrintMode(this.dataset.testimonialView);
                });
            });

            document.querySelectorAll('[data-download-pdf]').forEach(btn => {
                btn.addEventListener('click', function (e) {
                    e.preventDefault();
                    downloadPDF(this);
                });
            });
        });
    </script>
</main>
