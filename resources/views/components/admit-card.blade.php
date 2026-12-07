@props([
    'student',
    'serial' => null,
    'subjectName' => null,
    'qrCode' => null,
    'qrUrl' => null,
    'printedAt' => null,
    'isPublic' => false,
])

@php
    $studentPhotoUrl = null;
    if ($student->image_path) {
        if (str_starts_with($student->image_path, 'http://') || str_starts_with($student->image_path, 'https://')) {
            $studentPhotoUrl = $student->image_path;
        } elseif (str_starts_with($student->image_path, 'images/')) {
            $studentPhotoUrl = asset($student->image_path);
        } else {
            $studentPhotoUrl = asset('storage/' . ltrim($student->image_path, '/'));
        }
    }

    $resolvedSubject = $subjectName
        ?? $student->subject_name
        ?? $student->course?->name
        ?? '—';

    $resolvedSerial = $serial
        ?? $student->serial_number
        ?? sprintf('%06d', $student->id);

    $resolvedPrintDate = $printedAt ?? now()->format('d-m-Y');
@endphp

@vite(['resources/css/app.css', 'resources/css/admit-card.css', 'resources/js/app.js'])

<main class="admit-card-screen">
    <h1 class="sr-only">Admit Card for {{ $student->name }}</h1>

    <div class="admit-card-frame">
        <article class="admit-card" aria-label="Admit card for {{ $student->name }}">
            <img class="admit-card__template" src="{{ asset('images/admit-card-template.png') }}" alt="Admit Card Background" crossorigin="anonymous">

            {{-- Serial No. --}}
            <p class="admit-card__serial">
                Serial No.<span class="admit-card__serial-value">{{ $resolvedSerial }}</span>
            </p>

            {{-- Student Photo --}}
            <figure class="admit-card__photo">
                @if ($studentPhotoUrl)
                    <img src="{{ $studentPhotoUrl }}" alt="Photo of {{ $student->name }}" crossorigin="anonymous" onerror="this.onerror=null; this.parentElement.innerHTML='<div class=\'admit-card__photo-placeholder\'><svg viewBox=\'0 0 24 24\'><path d=\'M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z\'/></svg><span>NO PHOTO</span></div>';">
                @else
                    <div class="admit-card__photo-placeholder">
                        <svg viewBox="0 0 24 24">
                            <path d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z" />
                        </svg>
                        <span>NO PHOTO</span>
                    </div>
                @endif
            </figure>

            {{-- Left Student Details --}}
            <dl class="admit-card__student-details">
                <div>
                    <dt>Name of the Institute</dt>
                    <span class="colon">:</span>
                    <dd>{{ $student->institute_name ?? $student->branch?->name ?? '—' }}</dd>
                </div>
                <div>
                    <dt>Name of the Student</dt>
                    <span class="colon">:</span>
                    <dd>{{ $student->name }}</dd>
                </div>
                <div>
                    <dt>Father's Name</dt>
                    <span class="colon">:</span>
                    <dd>{{ $student->father_name ?? '—' }}</dd>
                </div>
                <div>
                    <dt>Mother's Name</dt>
                    <span class="colon">:</span>
                    <dd>{{ $student->mother_name ?? '—' }}</dd>
                </div>
                <div>
                    <dt>Date of Birth</dt>
                    <span class="colon">:</span>
                    <dd>{{ $student->date_of_birth ?? $student->dob ?? '—' }}</dd>
                </div>
                <div>
                    <dt>Session</dt>
                    <span class="colon">:</span>
                    <dd>{{ $student->session ?? '—' }}</dd>
                </div>
            </dl>

            {{-- Right Exam Details --}}
            <dl class="admit-card__exam-details">
                <div class="admit-card__exam-box-row">
                    <dt>Roll.No :</dt>
                    <dd>{{ $student->roll_number ?? '—' }}</dd>
                </div>
                <div class="admit-card__exam-box-row">
                    <dt>Reg.No :</dt>
                    <dd>{{ $student->registration_number ?? '—' }}</dd>
                </div>
                <div class="admit-card__exam-text-row">
                    <dt>Sex:</dt>
                    <dd>{{ $student->gender ?? $student->sex ?? '—' }}</dd>
                </div>
                <div class="admit-card__exam-text-row">
                    <dt>Type of the Examinee :</dt>
                    <dd>{{ $student->examinee_type ?? 'Regular' }}</dd>
                </div>
            </dl>

            {{-- Subject Name Block --}}
            <div class="admit-card__subject-block">
                <p class="admit-card__subject-label">Subject Name:</p>
                <p class="admit-card__subject-name">{{ $resolvedSubject }}</p>
            </div>

            {{-- QR Code --}}
            @if ($qrCode)
                <div class="admit-card__qr">
                    <img src="{{ $qrCode }}" alt="QR Verification" crossorigin="anonymous">
                </div>
            @endif

            {{-- Printing Date --}}
            <p class="admit-card__printing-date">Printing Date: {{ $resolvedPrintDate }}</p>
        </article>
    </div>

    {{-- Action Buttons --}}
    <nav class="admit-card-actions print:hidden" aria-label="Admit card actions">
        <button type="button" data-download-pdf class="rounded-xl bg-emerald-600 hover:bg-emerald-700 px-6 py-3 text-xs font-black uppercase tracking-wider text-white shadow-xl transition cursor-pointer active:scale-95 flex items-center gap-2 border border-emerald-500">
            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
            </svg>
            📥 Download PDF
        </button>

        <button type="button" data-download-image class="rounded-xl bg-blue-600 hover:bg-blue-700 px-6 py-3 text-xs font-black uppercase tracking-wider text-white shadow-xl transition cursor-pointer active:scale-95 flex items-center gap-2 border border-blue-500">
            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.409a2.25 2.25 0 013.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 001.5-1.5V6a1.5 1.5 0 00-1.5-1.5H3.75A1.5 1.5 0 002.25 6v12a1.5 1.5 0 001.5 1.5zm10.5-11.25h.008v.008h-.008V8.25zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0z" />
            </svg>
            🖼️ Download Image (ছবি)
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
            const cardEl = document.querySelector('.admit-card');
            const studentName = @json($student->name ?? 'Student');
            const cleanName = studentName.replace(/[^a-zA-Z0-9]+/g, '_').replace(/^_+|_+$/g, '') || 'Student';

            const EXPORT_WIDTH = 1123;
            const EXPORT_HEIGHT = 794;

            async function waitForImages(container) {
                const imgs = Array.from(container.querySelectorAll('img'));
                await Promise.all(imgs.map((img) => {
                    if (img.complete && img.naturalWidth > 0) return Promise.resolve();
                    return new Promise((resolve) => {
                        img.addEventListener('load', resolve, { once: true });
                        img.addEventListener('error', resolve, { once: true });
                        setTimeout(resolve, 3000);
                    });
                }));
            }

            async function captureFullScaleJpeg(pixelRatio = 3, quality = 0.96) {
                if (!cardEl) {
                    throw new Error('Admit card element not found');
                }
                if (!window.htmlToImage || typeof window.htmlToImage.toJpeg !== 'function') {
                    throw new Error('html-to-image is not loaded');
                }

                await waitForImages(cardEl);

                const prevWidth = cardEl.style.width;
                const prevHeight = cardEl.style.height;
                const prevMinWidth = cardEl.style.minWidth;

                cardEl.style.width = `${EXPORT_WIDTH}px`;
                cardEl.style.height = `${EXPORT_HEIGHT}px`;
                cardEl.style.minWidth = `${EXPORT_WIDTH}px`;

                try {
                    await new Promise((r) => requestAnimationFrame(() => requestAnimationFrame(r)));
                    return await window.htmlToImage.toJpeg(cardEl, {
                        quality,
                        pixelRatio,
                        width: EXPORT_WIDTH,
                        height: EXPORT_HEIGHT,
                        backgroundColor: '#ffffff',
                        cacheBust: true
                    });
                } finally {
                    cardEl.style.width = prevWidth;
                    cardEl.style.height = prevHeight;
                    cardEl.style.minWidth = prevMinWidth;
                }
            }

            async function downloadPDF(btnElement) {
                if (!cardEl) return;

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
                    const imgData = await captureFullScaleJpeg(3, 0.96);
                    const jsPDFConstructor = window.jspdf?.jsPDF || window.jsPDF;

                    if (!jsPDFConstructor) {
                        throw new Error('jsPDF is not loaded');
                    }

                    const pdf = new jsPDFConstructor({
                        orientation: 'landscape',
                        unit: 'mm',
                        format: 'a4',
                        compress: true
                    });

                    pdf.addImage(imgData, 'JPEG', 0, 0, 297, 210, undefined, 'FAST');
                    pdf.save(`AdmitCard_${cleanName}.pdf`);
                } catch (err) {
                    console.error('Admit Card PDF error:', err);
                    alert('PDF তৈরি করতে সমস্যা হয়েছে। অনুগ্রহ করে আবার চেষ্টা করুন।');
                } finally {
                    btnElement.innerHTML = originalHTML;
                    btnElement.disabled = false;
                }
            }

            async function downloadImage(btnElement) {
                if (!cardEl) return;

                const originalHTML = btnElement.innerHTML;
                btnElement.innerHTML = `
                    <svg class="size-4 animate-spin inline-block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                    </svg>
                    <span>ছবি ডাউনলোড হচ্ছে...</span>
                `;
                btnElement.disabled = true;

                try {
                    const imageUri = await captureFullScaleJpeg(3, 0.96);
                    const link = document.createElement('a');
                    link.download = `AdmitCard_${cleanName}.jpg`;
                    link.href = imageUri;
                    document.body.appendChild(link);
                    link.click();
                    document.body.removeChild(link);
                } catch (err) {
                    console.error('Admit Card Image error:', err);
                    alert('ছবি ডাউনলোড করতে সমস্যা হয়েছে। অনুগ্রহ করে আবার চেষ্টা করুন।');
                } finally {
                    btnElement.innerHTML = originalHTML;
                    btnElement.disabled = false;
                }
            }

            document.querySelectorAll('[data-download-pdf]').forEach(btn => {
                btn.addEventListener('click', function (e) {
                    e.preventDefault();
                    downloadPDF(this);
                });
            });

            document.querySelectorAll('[data-download-image]').forEach(btn => {
                btn.addEventListener('click', function (e) {
                    e.preventDefault();
                    downloadImage(this);
                });
            });
        });
    </script>
</main>
