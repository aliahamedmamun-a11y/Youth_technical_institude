@props([
    'student',
    'serial',
    'instituteCode',
    'instituteName',
    'examineeType',
    'qrCode',
    'qrUrl',
    'printedAt',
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

    $formattedSerial = trim(preg_replace('/^serial\s*no\.?\s*[:\-]?/i', '', $serial ?? ''));
    $formattedDob = $student->date_of_birth
        ? (\Carbon\Carbon::parse($student->date_of_birth)->format('Y-m-d'))
        : '—';
@endphp

@vite(['resources/css/app.css', 'resources/css/admit-card.css', 'resources/js/app.js'])

<main class="admit-card-screen">
    <h1 class="sr-only">Admit Card for {{ $student->name }}</h1>

    <div class="admit-card-frame">
        <article class="admit-card" aria-label="Admit card for {{ $student->name }}">
            {{-- public/images/admit-card-template.png লোড করা হচ্ছে --}}
            <img class="admit-card__template" src="{{ asset('images/admit-card-template.png') }}" crossorigin="anonymous" alt="">

            {{-- Serial No. --}}
            <p class="admit-card__serial">
                Serial No. <span class="admit-card__serial-value">{{ $formattedSerial ?: '—' }}</span>
            </p>

            {{-- Left Side Student Details --}}
            <dl class="admit-card__student-details" aria-label="Student information">
                <div>
                    <dt>Name of the Institute</dt>
                    <span class="colon">:</span>
                    <dd>{{ $student->branch?->name ?? $student->institute_name ?? $instituteName ?? '—' }}</dd>
                </div>
                <div>
                    <dt>Name of the Student</dt>
                    <span class="colon">:</span>
                    <dd>{{ $student->name ?? '—' }}</dd>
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
                    <dd>{{ $formattedDob }}</dd>
                </div>
                <div>
                    <dt>Session</dt>
                    <span class="colon">:</span>
                    <dd>{{ $student->session ?? '—' }}</dd>
                </div>
            </dl>

            {{-- Subject Name --}}
            <div class="admit-card__subject-block">
                <p class="admit-card__subject-label">Subject Name:</p>
                <p class="admit-card__subject-name">{{ $student->course?->name ?? '—' }}</p>
            </div>

            {{-- Student Photo --}}
            <figure class="admit-card__photo">
                @if ($studentPhotoUrl)
                    <img src="{{ $studentPhotoUrl }}" crossorigin="anonymous" alt="Photo of {{ $student->name }}">
                @else
                    <div class="admit-card__photo-placeholder" aria-label="Student photo not available">
                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <path d="M20 21a8 8 0 0 0-16 0M12 13a5 5 0 1 0 0-10 5 5 0 0 0 0 10Z" />
                        </svg>
                        <span>No photo</span>
                    </div>
                @endif
            </figure>

            {{-- Right Side Exam Details --}}
            <dl class="admit-card__exam-details" aria-label="Examination information">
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
                    <dd>{{ $student->gender ?? '—' }}</dd>
                </div>
                <div class="admit-card__exam-text-row">
                    <dt>Type of the Examinee :</dt>
                    <dd>{{ $examineeType ?? '—' }}</dd>
                </div>
            </dl>

            {{-- QR Code --}}
            <a class="admit-card__qr" href="{{ $qrUrl }}" aria-label="Open institute website">
                <img src="{{ $qrCode }}" crossorigin="anonymous" alt="QR code for {{ $qrUrl }}">
                <span>Scan to Verify</span>
            </a>

            {{-- Printing Date --}}
            <p class="admit-card__printing-date">Printing Date: {{ $printedAt->format('j M Y') }}</p>
        </article>
    </div>

    <nav class="admit-card-actions print:hidden mt-6 flex flex-wrap items-center justify-center gap-3" aria-label="Admit card actions">
        <button type="button" data-download-pdf class="rounded-xl bg-emerald-600 hover:bg-emerald-700 px-6 py-3 text-xs font-black uppercase tracking-wider text-white shadow-xl transition cursor-pointer active:scale-95 flex items-center gap-2 border border-emerald-500">
            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
            </svg>
            📄 Download PDF
        </button>

        <button type="button" data-download-image class="rounded-xl bg-sky-600 hover:bg-sky-700 px-6 py-3 text-xs font-black uppercase tracking-wider text-white shadow-xl transition cursor-pointer active:scale-95 flex items-center gap-2 border border-sky-500">
            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
            </svg>
            🖼️ Download Image (ছবি)
        </button>

        @if (! $isPublic)
            <a href="{{ route('super-admin.students.show', $student) }}" class="rounded-xl border border-slate-300 bg-white hover:bg-slate-50 px-6 py-3 text-xs font-black uppercase tracking-wider text-slate-700 transition">
                Back to student
            </a>
        @endif
    </nav>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const docEl = document.querySelector('.admit-card');
            const studentName = @json($student->name ?? 'Student');
            const cleanName = String(studentName).replace(/[^a-zA-Z0-9]/g, '_');

            async function waitForImages(container) {
                const imgs = Array.from(container.querySelectorAll('img'));
                await Promise.all(imgs.map(img => {
                    if (img.complete && img.naturalWidth > 0) return Promise.resolve();
                    return new Promise(resolve => {
                        img.addEventListener('load', resolve, { once: true });
                        img.addEventListener('error', resolve, { once: true });
                    });
                }));
            }

            function fallbackJsPDF(element, filename, finish) {
                if (typeof html2canvas !== 'undefined') {
                    html2canvas(element, {
                        scale: 3,
                        useCORS: true,
                        allowTaint: false,
                        logging: false,
                        backgroundColor: '#ffffff'
                    }).then(canvas => {
                        const imgData = canvas.toDataURL('image/jpeg', 0.98);
                        const jsPDF = window.jspdf ? window.jspdf.jsPDF : null;
                        if (jsPDF) {
                            const pdf = new jsPDF('landscape', 'mm', 'a4', true);
                            pdf.addImage(imgData, 'JPEG', 0, 0, 297, 210, undefined, 'FAST');
                            pdf.save(filename);
                        }
                        finish();
                    }).catch(err => {
                        console.error('jsPDF fallback error:', err);
                        finish();
                    });
                } else {
                    finish();
                }
            }

            async function downloadPDF(btnElement) {
                if (!docEl) return;

                const originalHTML = btnElement.innerHTML;
                btnElement.innerHTML = `
                    <svg class="size-4 animate-spin inline-block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                    </svg>
                    <span>PDF তৈরি হচ্ছে...</span>
                `;
                btnElement.disabled = true;

                await waitForImages(docEl);

                const filename = `AdmitCard_${cleanName}.pdf`;
                const finish = () => {
                    btnElement.innerHTML = originalHTML;
                    btnElement.disabled = false;
                };

                const opt = {
                    margin: 0,
                    filename: filename,
                    image: { type: 'jpeg', quality: 0.98 },
                    html2canvas: { scale: 3, useCORS: true, allowTaint: false, logging: false, backgroundColor: '#ffffff' },
                    jsPDF: { unit: 'mm', format: 'a4', orientation: 'landscape', compress: true }
                };

                if (typeof html2pdf !== 'undefined') {
                    html2pdf().set(opt).from(docEl).save().then(finish).catch(err => {
                        console.error('html2pdf error:', err);
                        fallbackJsPDF(docEl, filename, finish);
                    });
                } else {
                    fallbackJsPDF(docEl, filename, finish);
                }
            }

            async function downloadImage(btnElement) {
                if (!docEl) return;

                const originalHTML = btnElement.innerHTML;
                btnElement.innerHTML = `
                    <svg class="size-4 animate-spin inline-block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                    </svg>
                    <span>ছবি তৈরি হচ্ছে...</span>
                `;
                btnElement.disabled = true;

                await waitForImages(docEl);

                const filename = `AdmitCard_${cleanName}.jpg`;

                if (typeof html2canvas !== 'undefined') {
                    html2canvas(docEl, {
                        scale: 3,
                        useCORS: true,
                        allowTaint: false,
                        logging: false,
                        backgroundColor: '#ffffff'
                    }).then(canvas => {
                        const imageUri = canvas.toDataURL('image/jpeg', 0.98);
                        const link = document.createElement('a');
                        link.download = filename;
                        link.href = imageUri;
                        document.body.appendChild(link);
                        link.click();
                        document.body.removeChild(link);

                        btnElement.innerHTML = originalHTML;
                        btnElement.disabled = false;
                    }).catch(err => {
                        console.error('Image error:', err);
                        btnElement.innerHTML = originalHTML;
                        btnElement.disabled = false;
                    });
                } else {
                    btnElement.innerHTML = originalHTML;
                    btnElement.disabled = false;
                }
            }

            document.querySelectorAll('[data-download-pdf]').forEach(btn => {
                btn.addEventListener('click', function () { downloadPDF(this); });
            });

            document.querySelectorAll('[data-download-image]').forEach(btn => {
                btn.addEventListener('click', function () { downloadImage(this); });
            });
        });
    </script>
</main>
