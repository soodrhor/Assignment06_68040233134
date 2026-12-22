<?php
header('Content-Type: text/html; charset=UTF-8');

// Allowlist หลักสูตรและอัตราค่าลงทะเบียน (บาท/วัน) ฝั่ง Server
$courseRates = [
    'Web Development' => 500,
    'Data Analytics' => 700,
    'Artificial Intelligence' => 900,
    'Cybersecurity' => 800,
];
$allowedCourses = array_keys($courseRates);

// ตัวแปรเริ่มต้น (ตาม W09)
$values = [
    'applicant_code' => '',
    'full_name' => '',
    'email' => '',
    'course' => '',
    'days' => '',
];
$errors = [];
$isValid = false;
$isPost = ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';

$validatedDays = 0;
$ratePerDay = 0;
$totalFee = 0;

if ($isPost) {
    // รับข้อมูล ตรวจชนิด และตัดช่องว่างหัวท้ายทุกฟิลด์ (ตาม W11)
    foreach (array_keys($values) as $key) {
        $raw = $_POST[$key] ?? '';
        if (!is_string($raw)) {
            $errors[$key] = 'ชนิดข้อมูลไม่ถูกต้อง';
        } else {
            $values[$key] = trim($raw);
        }
    }

    // 1. รหัสผู้สมัคร: TR ตัวพิมพ์ใหญ่ ตามด้วยตัวเลข 3 หลัก (ตาม W15-W16)
    if (!isset($errors['applicant_code'])) {
        if ($values['applicant_code'] === '') {
            $errors['applicant_code'] = 'กรุณากรอกรหัสผู้สมัคร';
        } elseif (preg_match('/\ATR[0-9]{3}\z/', $values['applicant_code']) !== 1) {
            $errors['applicant_code'] = 'รหัสผู้สมัครต้องขึ้นต้นด้วย TR ตามด้วยตัวเลข 3 หลัก';
        }
    }

    // 2. ชื่อ-นามสกุล: ไม่ว่าง, UTF-8 ถูกต้อง และไม่เกิน 100 จุดรหัส Unicode (ตาม W17-W18)
    if (!isset($errors['full_name'])) {
        $fullName = $values['full_name'];
        if ($fullName === '') {
            $errors['full_name'] = 'กรุณากรอกชื่อ-นามสกุล';
        } elseif (preg_match('//u', $fullName) !== 1) {
            $errors['full_name'] = 'ข้อความต้องเป็น UTF-8 ที่ถูกต้อง';
        } else {
            if (function_exists('mb_strlen')) {
                $length = mb_strlen($fullName, 'UTF-8');
            } else {
                $length = preg_match_all('/./us', $fullName);
            }

            if ($length === false || $length > 100) {
                $errors['full_name'] = 'ชื่อ-นามสกุลต้องไม่เกิน 100 จุดรหัส Unicode';
            }
        }
    }

    // 3. อีเมล: ไม่ว่าง, UTF-8 ถูกต้อง และรูปแบบอีเมลถูกต้อง
    if (!isset($errors['email'])) {
        $email = $values['email'];
        if ($email === '') {
            $errors['email'] = 'กรุณากรอกอีเมล';
        } elseif (preg_match('//u', $email) !== 1) {
            $errors['email'] = 'ข้อความต้องเป็น UTF-8 ที่ถูกต้อง';
        } elseif (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = 'รูปแบบอีเมลไม่ถูกต้อง';
        }
    }

    // 4. หลักสูตร: ตรวจสอบด้วย Allowlist แบบ Strict (ตาม W21)
    if (!isset($errors['course'])) {
        if ($values['course'] === '') {
            $errors['course'] = 'กรุณาเลือกหลักสูตรอบรม';
        } elseif (!in_array($values['course'], $allowedCourses, true)) {
            $errors['course'] = 'กรุณาเลือกหลักสูตรจากรายการที่กำหนดเท่านั้น';
        }
    }

    // 5. จำนวนวัน: Required -> Format -> Range 1-3 วัน (ตาม W19-W20)
    if (!isset($errors['days'])) {
        $days = $values['days'];
        if ($days === '') {
            $errors['days'] = 'กรุณากรอกจำนวนวันที่อบรม';
        } elseif (preg_match('/\A[0-9]+\z/', $days) !== 1) {
            $errors['days'] = 'จำนวนวันต้องเป็นจำนวนเต็ม (1-3 วัน)';
        } else {
            $daysInt = filter_var(
                $days,
                FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 1, 'max_range' => 3]]
            );
            if ($daysInt === false) {
                if (preg_match('/\A0[0-9]+\z/', $days) === 1) {
                    $errors['days'] = 'รูปแบบจำนวนวันไม่ถูกต้อง กรุณากรอกตัวเลข 1-3 โดยไม่มีศูนย์นำหน้า';
                } else {
                    $errors['days'] = 'จำนวนวันต้องอยู่ระหว่าง 1-3 วัน';
                }
            } else {
                $validatedDays = $daysInt;
            }
        }
    }

    // ตัดสินผล Validation และคำนวณค่าลงทะเบียนฝั่ง Server (ตาม W23)
    $isValid = count($errors) === 0;
    if ($isValid) {
        $ratePerDay = $courseRates[$values['course']];
        $totalFee = $ratePerDay * $validatedDays;
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>ลงทะเบียนเข้าร่วมกิจกรรมอบรม | IT25305</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
    <div class="gemini-badge">Gemini</div>
    <div class="page-wrapper">

    <div class="page-wrapper">
        <main class="portal-card">
            <aside class="portal-brand" aria-label="ข้อมูลระบบและอัตราค่าลงทะเบียน">
                <div class="brand-header">
                    <div class="brand-monogram" aria-hidden="true">IT</div>
                    <div>
                        <p class="brand-tag">IT25305 · Assignment Week 06</p>
                        <h1 class="brand-title">ระบบลงทะเบียนเข้าร่วมกิจกรรมอบรม</h1>
                    </div>
                </div>

                <p class="brand-desc">
                    ระบบรับข้อมูล ตรวจสอบความถูกต้องฝั่ง Server และคำนวณค่าลงทะเบียนอัตโนมัติ (ยังไม่เชื่อมต่อฐานข้อมูล)
                </p>

                <div class="rate-section">
                    <h2 class="rate-heading">หลักสูตรและอัตราค่าลงทะเบียน</h2>
                    <ul class="rate-list">
                        <?php foreach ($courseRates as $courseName => $rate) { ?>
                            <li class="rate-item">
                                <span class="rate-name"><?php echo htmlspecialchars($courseName, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></span>
                                <span class="rate-price"><?php echo htmlspecialchars(number_format($rate), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?> บาท/วัน</span>
                            </li>
                        <?php } ?>
                    </ul>
                </div>

                <p class="brand-footer">
                    โครงการตัวอย่างเพื่อการศึกษา รายวิชาการเขียนโปรแกรมบนเว็บ<br>
                    ไม่ใช่หน้าเข้าสู่ระบบจริงของมหาวิทยาลัย
                </p>
            </aside>

            <section class="portal-form-area">
                <header class="form-header">
                    <h2>แบบฟอร์มลงทะเบียนอบรม</h2>
                    <p class="subtitle">กรุณากรอกข้อมูลให้ครบถ้วนแล้วกดปุ่ม “ลงทะเบียน”</p>
                </header>

                <div class="test-toolbar" aria-label="กรอกข้อมูลทดสอบอัตโนมัติ">
                    <span class="test-label">กรอกข้อมูลทดสอบ:</span>
                    <div class="test-buttons">
                        <button type="button" class="btn-test btn-test-valid" data-case="valid">กรณีที่ 1: ถูกต้อง</button>
                        <button type="button" class="btn-test btn-test-invalid" data-case="invalid">กรณีที่ 2: ผิดหลายฟิลด์</button>
                        <button type="button" class="btn-test btn-test-escape" data-case="escape">กรณีที่ 3: Escaping</button>
                    </div>
                </div>

                <?php if ($isPost && !$isValid) { ?>
                    <div class="alert-error" role="alert">
                        <strong>กรุณาแก้ไขข้อมูลที่ไม่ถูกต้อง</strong>
                        <span>ข้อมูลเดิมยังคงอยู่ในแบบฟอร์ม กรุณาตรวจสอบช่องที่มีข้อความสีแดง</span>
                    </div>
                <?php } ?>

                <form action="index.php" method="post" novalidate>
                    <div class="field-group">
                        <label for="applicant_code">รหัสผู้สมัคร</label>
                        <input
                            type="text"
                            id="applicant_code"
                            name="applicant_code"
                            placeholder="เช่น TR001"
                            autocomplete="off"
                            value="<?php echo htmlspecialchars($values['applicant_code'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>"
                            class="<?php echo isset($errors['applicant_code']) ? 'is-invalid' : ''; ?>"
                            aria-invalid="<?php echo isset($errors['applicant_code']) ? 'true' : 'false'; ?>"
                            <?php if (isset($errors['applicant_code'])) { echo 'aria-describedby="err-applicant-code"'; } ?>
                        >
                        <?php if (isset($errors['applicant_code'])) { ?>
                            <p id="err-applicant-code" class="error"><?php echo htmlspecialchars($errors['applicant_code'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></p>
                        <?php } else { ?>
                            <p class="hint">ขึ้นต้นด้วย TR ตัวพิมพ์ใหญ่ ตามด้วยตัวเลข 3 หลัก</p>
                        <?php } ?>
                    </div>

                    <div class="field-group">
                        <label for="full_name">ชื่อ-นามสกุล</label>
                        <input
                            type="text"
                            id="full_name"
                            name="full_name"
                            placeholder="เช่น สมชาย ใจดี"
                            value="<?php echo htmlspecialchars($values['full_name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>"
                            class="<?php echo isset($errors['full_name']) ? 'is-invalid' : ''; ?>"
                            aria-invalid="<?php echo isset($errors['full_name']) ? 'true' : 'false'; ?>"
                            <?php if (isset($errors['full_name'])) { echo 'aria-describedby="err-full-name"'; } ?>
                        >
                        <?php if (isset($errors['full_name'])) { ?>
                            <p id="err-full-name" class="error"><?php echo htmlspecialchars($errors['full_name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></p>
                        <?php } ?>
                    </div>

                    <div class="field-group">
                        <label for="email">อีเมล</label>
                        <input
                            type="email"
                            id="email"
                            name="email"
                            placeholder="เช่น somchai@example.com"
                            value="<?php echo htmlspecialchars($values['email'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>"
                            class="<?php echo isset($errors['email']) ? 'is-invalid' : ''; ?>"
                            aria-invalid="<?php echo isset($errors['email']) ? 'true' : 'false'; ?>"
                            <?php if (isset($errors['email'])) { echo 'aria-describedby="err-email"'; } ?>
                        >
                        <?php if (isset($errors['email'])) { ?>
                            <p id="err-email" class="error"><?php echo htmlspecialchars($errors['email'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></p>
                        <?php } ?>
                    </div>

                    <div class="field-row">
                        <div class="field-group">
                            <label for="course">หลักสูตรอบรม</label>
                            <select
                                id="course"
                                name="course"
                                class="<?php echo isset($errors['course']) ? 'is-invalid' : ''; ?>"
                                aria-invalid="<?php echo isset($errors['course']) ? 'true' : 'false'; ?>"
                                <?php if (isset($errors['course'])) { echo 'aria-describedby="err-course"'; } ?>
                            >
                                <option value="">-- เลือกหลักสูตร --</option>
                                <?php foreach ($courseRates as $courseName => $rate) { ?>
                                    <option
                                        value="<?php echo htmlspecialchars($courseName, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>"
                                        <?php if ($values['course'] === $courseName) { echo 'selected'; } ?>
                                    >
                                        <?php echo htmlspecialchars($courseName, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?> (<?php echo htmlspecialchars(number_format($rate), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?> บาท/วัน)
                                    </option>
                                <?php } ?>
                            </select>
                            <?php if (isset($errors['course'])) { ?>
                                <p id="err-course" class="error"><?php echo htmlspecialchars($errors['course'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></p>
                            <?php } ?>
                        </div>

                        <div class="field-group">
                            <label for="days">จำนวนวันที่อบรม</label>
                            <input
                                type="text"
                                id="days"
                                name="days"
                                inputmode="numeric"
                                placeholder="1-3"
                                autocomplete="off"
                                value="<?php echo htmlspecialchars($values['days'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>"
                                class="<?php echo isset($errors['days']) ? 'is-invalid' : ''; ?>"
                                aria-invalid="<?php echo isset($errors['days']) ? 'true' : 'false'; ?>"
                                <?php if (isset($errors['days'])) { echo 'aria-describedby="err-days"'; } ?>
                            >
                            <?php if (isset($errors['days'])) { ?>
                                <p id="err-days" class="error"><?php echo htmlspecialchars($errors['days'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></p>
                            <?php } else { ?>
                                <p class="hint">จำนวนเต็ม 1-3 วัน</p>
                            <?php } ?>
                        </div>
                    </div>

                    <div class="actions">
                        <button type="submit" class="btn-submit">ลงทะเบียน</button>
                        <a class="btn-reset" href="index.php">ล้างข้อมูล</a>
                    </div>
                </form>

                <?php if ($isValid) { ?>
                    <section class="notice" aria-live="polite">
                        <h2>ข้อมูลลงทะเบียนผ่านการตรวจสอบ</h2>
                        <dl class="summary-grid">
                            <div>
                                <dt>รหัสผู้สมัคร</dt>
                                <dd><?php echo htmlspecialchars($values['applicant_code'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></dd>
                            </div>
                            <div>
                                <dt>ชื่อ-นามสกุล</dt>
                                <dd><?php echo htmlspecialchars($values['full_name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></dd>
                            </div>
                            <div>
                                <dt>อีเมล</dt>
                                <dd><?php echo htmlspecialchars($values['email'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></dd>
                            </div>
                            <div>
                                <dt>หลักสูตร</dt>
                                <dd><?php echo htmlspecialchars($values['course'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></dd>
                            </div>
                            <div>
                                <dt>จำนวนวัน</dt>
                                <dd><?php echo htmlspecialchars((string) $validatedDays, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?> วัน (<?php echo htmlspecialchars(number_format($ratePerDay), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?> บาท/วัน)</dd>
                            </div>
                            <div class="summary-total">
                                <dt>ค่าลงทะเบียนทั้งหมด</dt>
                                <dd><?php echo htmlspecialchars(number_format($totalFee, 2), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?> บาท</dd>
                            </div>
                        </dl>
                        <p class="note-muted">ยังไม่ได้บันทึกลงฐานข้อมูล</p>
                    </section>
                <?php } ?>
            </section>
        </main>
    </div>

    <script>
        (() => {
            const testCases = {
                valid: {
                    applicant_code: 'TR001',
                    full_name: 'สมชาย ใจดี',
                    email: 'somchai@example.com',
                    course: 'Web Development',
                    days: '2',
                },
                invalid: {
                    applicant_code: 'AB001',
                    full_name: 'สมชาย ใจดี',
                    email: 'somchai@',
                    course: 'Web Development',
                    days: '4',
                },
                escape: {
                    applicant_code: 'TR001',
                    full_name: '<b>Somchai</b>',
                    email: 'somchai@example.com',
                    course: 'Web Development',
                    days: '2',
                },
            };

            document.querySelectorAll('.btn-test[data-case]').forEach((button) => {
                button.addEventListener('click', () => {
                    const data = testCases[button.dataset.case];
                    if (!data) return;

                    Object.entries(data).forEach(([fieldId, value]) => {
                        const el = document.getElementById(fieldId);
                        if (el) {
                            el.value = value;
                        }
                    });

                    const submitBtn = document.querySelector('.btn-submit');
                    if (submitBtn) {
                        submitBtn.focus();
                    }
                });
            });
        })();
    </script>
</body>
</html>