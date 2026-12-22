# ระบบลงทะเบียนเข้าร่วมกิจกรรมอบรม (Assignment Week 06)

รายวิชา **IT25305 การเขียนโปรแกรมบนเว็บ** — งานรายบุคคล  
พัฒนาด้วย HTML, CSS และ PHP โดยประยุกต์ใช้ความรู้จากคู่มือปฏิบัติการ PHP Form Handling and Validation (Workshop W01–W44) ยังไม่เชื่อมต่อฐานข้อมูล

## โครงสร้างไฟล์

```text
assignment06/
├── index.php
├── README.md
└── assets/
    └── style.css
```

## วิธีเปิดใช้งานผ่าน XAMPP

1. เปิด **XAMPP Control Panel** และกด **Start** ที่บริการ **Apache**
2. คัดลอกโฟลเดอร์ `assignment06` ไปไว้ที่ `C:\xampp\htdocs\assignment06\`
3. เปิด Terminal ในโฟลเดอร์โครงการ แล้วตรวจไวยากรณ์ PHP:
   ```powershell
   C:\xampp\php\php.exe -l index.php
   ```
4. เปิดเบราว์เซอร์ไปที่ `http://localhost/assignment06/index.php`

## เงื่อนไขการตรวจสอบและความปลอดภัย

- ตรวจ HTTP Method (`$_SERVER['REQUEST_METHOD'] === 'POST'`) และชนิดข้อมูลด้วย `is_string()` ก่อน `trim()` - **รหัสผู้สมัคร:** `/\ATR[0-9]{3}\z/` (`TR` ตัวพิมพ์ใหญ่ตามด้วยตัวเลข 3 หลัก) - **ชื่อ-นามสกุล:** ไม่ว่าง, UTF-8 ถูกต้อง (`preg_match('//u', ...)`) และยาวไม่เกิน 100 จุดรหัส Unicode (`mb_strlen` พร้อม Fallback `preg_match_all('/./us', ...)`) - **อีเมล:** ไม่ว่าง และผ่าน `filter_var(..., FILTER_VALIDATE_EMAIL)` - **หลักสูตร:** ตรวจสอบด้วย Allowlist ฝั่ง Server (`in_array(..., true)`) - Web Development: 500 บาท/วัน - Data Analytics: 700 บาท/วัน - Artificial Intelligence: 900 บาท/วัน - Cybersecurity: 800 บาท/วัน - **จำนวนวัน:** ตรวจ Required → Format (`/\A[0-9]+\z/`) → Range 1–3 วัน (`FILTER_VALIDATE_INT`) และปฏิเสธศูนย์นำหน้า - **Sticky Form:** แสดงข้อผิดพลาดรายฟิลด์พร้อมกันและคงค่าที่กรอกไว้เดิม - **Output Escaping:** เรียก `htmlspecialchars(..., ENT_QUOTES \vert{} ENT_SUBSTITUTE, 'UTF-8')` ทุกจุดแสดงผล - **Server-side Calculation:** คำนวณ `อัตราต่อวัน × จำนวนวัน` เฉพาะเมื่อ `$isValid` เป็น `true`

## กรณีทดสอบหลัก

| กรณี | ข้อมูลทดสอบ | ผลลัพธ์ที่คาดหวัง |
| :--- | :--- | :--- |
| 1. ข้อมูลถูกต้อง | `TR001`, `สมชาย ใจดี`, `somchai@example.com`, `Web Development`, `2` | แสดงกรอบ `.notice` ค่าลงทะเบียน `1,000.00 บาท` |
| 2. ข้อมูลผิดหลายฟิลด์ | `AB001`, `สมชาย ใจดี`, `somchai@`, `Web Development`, `4` | แสดงข้อผิดพลาดรหัส อีเมล และจำนวนวันพร้อมกัน พร้อมคงค่าเดิม |
| 3. Output Escaping | `TR001`, `<b>Somchai</b>`, `somchai@example.com`, `Web Development`, `2` | แสดง `<b>Somchai</b>` เป็นข้อความธรรมดา (ไม่เป็นตัวหนา) |