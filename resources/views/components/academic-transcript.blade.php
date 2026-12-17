@props([
    'student',
    'pages',
    'cumulativeGpa' => null,
    'letterGrade' => null,
    'instituteName' => null,
    'gradingScale' => [],
    'isPublic' => false,
])

@php
    $transcriptImagePath = public_path('images/academic-transcript-template.png');
    $transcriptTemplateUrl = asset('images/academic-transcript-template.png');
    if (file_exists($transcriptImagePath)) {
        $transcriptTemplateUrl .= '?v=' . filemtime($transcriptImagePath);
    }

    $branchApp = $student->branch_application
        ?? \App\Models\BranchApplication::query()
            ->where('id', (int) $student->branch_id)
            ->orWhere('username', $student->branch_id)
            ->orWhere('institute_name', $student->branch_id)
            ->orWhere('institute_name', $student->institute_name)
            ->first();

    $headSignatureUrl = $branchApp?->director_signature_path
        ? asset('storage/' . ltrim($branchApp->director_signature_path, '/'))
        : null;

    $defaultGradingRows = [
        ['range' => '80 or Above', 'grade' => 'A+', 'gp' => '4.00'],
        ['range' => '75 - Below 80', 'grade' => 'A', 'gp' => '3.75'],
        ['range' => '70 - Below 75', 'grade' => 'A-', 'gp' => '3.50'],
        ['range' => '65 - Below 70', 'grade' => 'B+', 'gp' => '3.25'],
        ['range' => '60 - Below 65', 'grade' => 'B', 'gp' => '3.00'],
        ['range' => '55 - Below 60', 'grade' => 'B-', 'gp' => '2.75'],
        ['range' => '50 - Below 55', 'grade' => 'C+', 'gp' => '2.50'],
        ['range' => '45 - Below 50', 'grade' => 'C', 'gp' => '2.25'],
        ['range' => '40 - Below 45', 'grade' => 'D', 'gp' => '2.00'],
        ['range' => 'Below 40', 'grade' => 'F', 'gp' => '0.00'],
    ];

    $resolvedGradingRows = collect(!empty($gradingScale) ? $gradingScale : $defaultGradingRows)
        ->map(function ($row) {
            $arr = is_array($row) ? $row : (array) $row;
            $range = $arr['range'] ?? $arr['marks'] ?? $arr['percentage'] ?? ($arr[0] ?? '');
            $grade = $arr['grade'] ?? $arr['letter_grade'] ?? ($arr[1] ?? '');
            $gp = $arr['gp'] ?? $arr['grade_point'] ?? $arr['gpa'] ?? $arr['point'] ?? ($arr[2] ?? '');

            return [
                'range' => $range,
                'grade' => $grade,
                'gp' => ($gp !== '' && $gp !== null) ? number_format((float) $gp, 2) : '',
            ];
        })
        ->all();

    $fallbackQr = $student->qr_code
        ?? 'https://api.qrserver.com/v1/create-qr-code/?size=240x240&data=' . urlencode(url()->current());

    $pagesCollection = collect($pages ?? []);
    $allWeightedPoints = 0;
    $allCredits = 0;
    foreach ($pagesCollection as $p) {
        $subs = collect($p['subjects'] ?? []);
        foreach ($subs as $s) {
            if ($s && isset($s->grade_point) && $s->grade_point !== null && $s->grade_point !== '' && isset($s->credit) && (float) $s->credit > 0) {
                $cr = (float) $s->credit;
                $gp = (float) $s->grade_point;
                $allWeightedPoints += ($cr * $gp);
                $allCredits += $cr;
            }
        }
    }

    $computedCgpa = ($cumulativeGpa !== null && $cumulativeGpa !== '')
        ? (float) $cumulativeGpa
        : (($student->cgpa !== null && $student->cgpa !== '')
            ? (float) $student->cgpa
            : ($allCredits > 0 ? round($allWeightedPoints / $allCredits, 2) : null));
@endphp

@vite(['resources/css/app.css', 'resources/css/academic-transcript.css', 'resources/js/app.js'])

<main class="transcript-screen">
    <h1 class="sr-only">Academic transcript for {{ $student->name }}</h1>

    <div class="transcript-stack">
        @foreach ($pagesCollection as $page)
            @php
                $result = $page['result'] ?? null;
                $pageSubjects = collect($page['subjects'] ?? []);
                $pageQr = $page['verificationQrCode'] ?? $fallbackQr;
                $rawPubDate = $page['publishedAt'] ?? $result?->published_at ?? $student->publication_date ?? $student->created_at ?? now();
                $formattedPubDate = $rawPubDate instanceof \Carbon\CarbonInterface
                    ? $rawPubDate->format('d M Y')
                    : \Illuminate\Support\Carbon::parse((string) $rawPubDate)->format('d M Y');

                $semLabel = $page['semesterName'] ?? $result?->semester ?? 'Semester';

                $semWeighted = 0;
                $semCredits = 0;
                foreach ($pageSubjects as $sub) {
                    if ($sub && isset($sub->credit) && (float) $sub->credit > 0) {
                        $cr = (float) $sub->credit;
                        $semCredits += $cr;
                        if (isset($sub->grade_point) && $sub->grade_point !== null && $sub->grade_point !== '') {
                            $semWeighted += ($cr * (float) $sub->grade_point);
                        }
                    }
                }

                $displaySemGpa = ($result?->gpa !== null && $result?->gpa !== '')
                    ? number_format((float) $result->gpa, 2)
                    : ($semCredits > 0 ? number_format($semWeighted / $semCredits, 2) : '');

                $rawStatus = strtolower(trim((string) ($page['outcome'] ?? $result?->status ?? '')));
                $hasGrades = $pageSubjects->contains(function ($sub) {
                    return $sub && (
                        (isset($sub->grade_point) && $sub->grade_point !== null && $sub->grade_point !== '') ||
                        (isset($sub->grade) && trim((string) $sub->grade) !== '')
                    );
                });
                $hasGpa = ($result?->gpa !== null && $result?->gpa !== '');

                if (in_array($rawStatus, ['failed', 'fail', 'f'])) {
                    $displayResult = 'Failed';
                } elseif (in_array($rawStatus, ['passed', 'pass', 'published'])) {
                    $displayResult = 'Passed';
                } elseif ($rawStatus !== '' && !in_array($rawStatus, ['pending', 'draft', 'unpublished', 'none', 'null', '—', '-'])) {
                    $displayResult = ucfirst($rawStatus);
                } elseif ($hasGpa || $hasGrades) {
                    $hasFailedSubject = $pageSubjects->contains(function ($sub) {
                        if (!$sub) return false;
                        $subGrade = strtoupper(trim((string) ($sub->grade ?? '')));
                        $subGp = (isset($sub->grade_point) && $sub->grade_point !== null && $sub->grade_point !== '')
                            ? (float) $sub->grade_point
                            : null;
                        return $subGrade === 'F' || ($subGp !== null && $subGp <= 0);
                    });
                    $displayResult = $hasFailedSubject ? 'Failed' : 'Passed';
                } else {
                    $displayResult = '';
                }
            @endphp

            <article class="transcript-page" data-transcript-page aria-label="Academic transcript page {{ $loop->iteration }} of {{ $loop->count }} for {{ $student->name }}">
                <img class="transcript-template" src="{{ $transcriptTemplateUrl }}" alt="" crossorigin="anonymous" loading="eager" onerror="this.style.display='none';">

                <div class="ts-field ts-field--serial">
                    Serial No: {{ str_replace('TRANS-', '', $page['serial'] ?? sprintf('%06d', $student->id)) }}
                </div>

                <div class="ts-field ts-field--semester">
                    {{ $semLabel }}
                </div>

                <div class="transcript-student-info-box">
                    <div class="ts-row"><span class="ts-label">Name of Student</span><span class="ts-sep">:</span><span class="ts-val">{{ $student->name }}</span></div>
                    <div class="ts-row"><span class="ts-label">Father's Name</span><span class="ts-sep">:</span><span class="ts-val">{{ $student->father_name ?? '—' }}</span></div>
                    <div class="ts-row"><span class="ts-label">Mother's Name</span><span class="ts-sep">:</span><span class="ts-val">{{ $student->mother_name ?? '—' }}</span></div>
                    <div class="ts-row"><span class="ts-label">Roll No</span><span class="ts-sep">:</span><span class="ts-val">{{ $student->roll_number ?? '—' }}</span></div>
                    <div class="ts-row"><span class="ts-label">Registration No</span><span class="ts-sep">:</span><span class="ts-val">{{ $student->registration_number ?? '—' }}</span></div>
                    <div class="ts-row"><span class="ts-label">Institution</span><span class="ts-sep">:</span><span class="ts-val">{{ $student->institute_name ?? $student->branch?->name ?? $instituteName ?? '—' }}</span></div>
                    <div class="ts-row"><span class="ts-label">Technology</span><span class="ts-sep">:</span><span class="ts-val">{{ $student->course?->name ?? '—' }}</span></div>
                    <div class="ts-row"><span class="ts-label">Course Duration</span><span class="ts-sep">:</span><span class="ts-val">{{ $student->duration ?? $student->course?->duration ?? '—' }}</span></div>
                    <div class="ts-row"><span class="ts-label">Session</span><span class="ts-sep">:</span><span class="ts-val">{{ $result?->session ?? $student->session ?? '—' }}</span></div>
                    <div class="ts-row"><span class="ts-label">Credit</span><span class="ts-sep">:</span><span class="ts-val">{{ $page['totalCredits'] ?? $result?->total_credit ?? ($semCredits > 0 ? $semCredits : '—') }}</span></div>
                    <div class="ts-row"><span class="ts-label">Final CGPA</span><span class="ts-sep">:</span><span class="ts-val">{{ $computedCgpa !== null ? number_format($computedCgpa, 2) : '—' }}</span></div>
                    <div class="ts-row"><span class="ts-label">Letter Grade</span><span class="ts-sep">:</span><span class="ts-val">{{ $letterGrade ?? $student->grade ?? '—' }}</span></div>
                </div>

                <aside class="ts-grading-box" aria-label="Grading System">
                    <div class="ts-grading-title">Grading System</div>
                    <table class="ts-grading-table">
                        <thead>
                            <tr>
                                <th>% of Marks</th>
                                <th>Grade</th>
                                <th>GP</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($resolvedGradingRows as $row)
                                <tr>
                                    <td>{{ $row['range'] }}</td>
                                    <td>{{ $row['grade'] }}</td>
                                    <td>{{ $row['gp'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </aside>

                <div class="transcript-main-table-container">
                    <table class="ts-table" aria-label="Subjects and Marks">
                        <thead>
                            <tr>
                                <th style="width: 17%;">Subjects<br>Code</th>
                                <th style="width: 49%;">Subjects Name</th>
                                <th style="width: 11%;">Credit<br>Hours</th>
                                <th style="width: 11%;">Letter<br>Grade</th>
                                <th style="width: 12%;">Grade<br>Points</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($pageSubjects as $subject)
                                <tr data-transcript-subject-row>
                                    <td>{{ $subject?->code ?? '' }}</td>
                                    <td style="text-align: left; padding-left: 12px;">{{ $subject?->title ?? '' }}</td>
                                    <td>{{ isset($subject?->credit) && $subject->credit !== '' ? number_format((float) $subject->credit, 0) : '' }}</td>
                                    <td>{{ $subject?->grade ?? '' }}</td>
                                    <td>{{ isset($subject?->grade_point) && $subject->grade_point !== null && $subject->grade_point !== '' ? number_format((float) $subject->grade_point, 2) : '' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>

                    <table class="ts-result-summary-box" aria-label="Semester GPA and Result">
                        <tbody>
                            <tr>
                                <td>{{ $semLabel }} GPA</td>
                                <td>{{ $displaySemGpa }}</td>
                            </tr>
                            <tr>
                                <td>Result</td>
                                <td>{{ $displayResult }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="ts-bottom-left-meta">
                    <div class="ts-footer-qr">
                        <img src="{{ $pageQr }}" alt="Verification QR Code" crossorigin="anonymous" onerror="this.style.display='none';">
                    </div>
                    <div class="ts-published-date">Result Published: {{ $formattedPubDate }}</div>
                </div>

                @if ($headSignatureUrl)
                    <div class="ts-head-signature" data-ts-signature>
                        <img src="{{ $headSignatureUrl }}" alt="Branch Signature" crossorigin="anonymous" onerror="this.closest('[data-ts-signature]')?.remove();">
                    </div>
                @endif
            </article>
        @endforeach
    </div>

    <nav class="transcript-actions print:hidden mt-6 flex flex-wrap items-center justify-center gap-3" aria-label="Academic transcript actions">
        <button type="button" data-download-pdf class="rounded-xl bg-emerald-600 hover:bg-emerald-700 px-6 py-3 text-xs font-black uppercase tracking-wider text-white shadow-xl transition cursor-pointer active:scale-95 flex items-center gap-2 border border-emerald-500">
            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
            </svg>
            📥 Download PDF (সরাসরি পিডিএফ ডাউনলোড)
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

    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const screen = document.querySelector('.transcript-screen');
            const doc = document.querySelector('.transcript-stack');

            async function waitForAssetsReady(container) {
                const imgs = Array.from(container.querySelectorAll('img'));
                await Promise.all(imgs.map((img) => {
                    if (img.complete && img.naturalWidth > 0) return Promise.resolve();
                    return new Promise((resolve) => {
                        img.addEventListener('load', resolve, { once: true });
                        img.addEventListener('error', () => {
                            const sigWrap = img.closest('[data-ts-signature]');
                            if (sigWrap) sigWrap.remove();
                            resolve();
                        }, { once: true });
                        setTimeout(resolve, 4000);
                    });
                }));
                if (document.fonts && document.fonts.ready) {
                    await document.fonts.ready;
                }
                await new Promise((r) => requestAnimationFrame(() => requestAnimationFrame(r)));
            }

            async function captureAllPagesSharp() {
                const pages = Array.from(document.querySelectorAll('[data-transcript-page]'));
                if (!pages.length || typeof html2canvas === 'undefined') {
                    return [];
                }

                await waitForAssetsReady(document);

                const prevScrollX = window.scrollX;
                const prevScrollY = window.scrollY;
                const wasExporting = screen ? screen.classList.contains('is-exporting') : false;

                if (screen) {
                    screen.classList.add('is-exporting');
                }
                await new Promise((r) => requestAnimationFrame(() => requestAnimationFrame(r)));

                const canvases = [];
                try {
                    for (const page of pages) {
                        const canvas = await html2canvas(page, {
                            scale: 2,
                            useCORS: true,
                            allowTaint: true,
                            backgroundColor: '#ffffff',
                            logging: false
                        });
                        canvases.push(canvas);
                    }
                } finally {
                    if (screen && !wasExporting) {
                        screen.classList.remove('is-exporting');
                    }
                    window.scrollTo(prevScrollX, prevScrollY);
                }

                return canvases;
            }

            async function generateTranscriptPDF(filename, finish) {
                const jsPDF = window.jspdf?.jsPDF || window.jsPDF;

                if (!jsPDF || typeof html2canvas === 'undefined') {
                    window.print();
                    finish();
                    return;
                }

                try {
                    const canvases = await captureAllPagesSharp();
                    if (!canvases.length) {
                        window.print();
                        return;
                    }

                    const pdf = new jsPDF({
                        orientation: 'portrait',
                        unit: 'mm',
                        format: 'a4',
                        compress: true
                    });

                    canvases.forEach((canvas, i) => {
                        const imgData = canvas.toDataURL('image/png', 1.0);
                        if (i > 0) {
                            pdf.addPage('a4', 'portrait');
                        }
                        pdf.addImage(imgData, 'PNG', 0, 0, 210, 297, undefined, 'FAST');
                    });

                    pdf.save(filename);
                } catch (err) {
                    console.error('PDF generation error:', err);
                    window.print();
                } finally {
                    finish();
                }
            }

            const downloadPdfBtn = document.querySelector('[data-download-pdf]');
            if (downloadPdfBtn) {
                downloadPdfBtn.addEventListener('click', async function () {
                    const originalText = downloadPdfBtn.innerHTML;
                    downloadPdfBtn.innerHTML = `
                        <svg class="size-4 animate-spin inline-block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                        </svg>
                        <span>PDF তৈরি হচ্ছে...</span>
                    `;
                    downloadPdfBtn.disabled = true;

                    const studentName = '{{ Str::slug($student->name) }}' || 'student';
                    const filename = `academic-transcript-${studentName}.pdf`;

                    await generateTranscriptPDF(filename, () => {
                        downloadPdfBtn.innerHTML = originalText;
                        downloadPdfBtn.disabled = false;
                    });
                });
            }

            const downloadImgBtn = document.querySelector('[data-download-image]');
            if (downloadImgBtn) {
                downloadImgBtn.addEventListener('click', async function () {
                    const originalText = downloadImgBtn.innerHTML;
                    downloadImgBtn.innerHTML = `
                        <svg class="size-4 animate-spin inline-block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                        </svg>
                        <span>ছবি তৈরি হচ্ছে...</span>
                    `;
                    downloadImgBtn.disabled = true;

                    try {
                        const canvases = await captureAllPagesSharp();
                        const firstCanvas = canvases[0] || null;
                        if (firstCanvas) {
                            const studentName = '{{ Str::slug($student->name) }}' || 'student';
                            const link = document.createElement('a');
                            link.download = `academic-transcript-${studentName}.png`;
                            link.href = firstCanvas.toDataURL('image/png', 1.0);
                            document.body.appendChild(link);
                            link.click();
                            document.body.removeChild(link);
                        }
                    } catch (err) {
                        console.error('Image generation error:', err);
                    } finally {
                        downloadImgBtn.innerHTML = originalText;
                        downloadImgBtn.disabled = false;
                    }
                });
            }
        });
    </script>
</main>
