<?php
// اگر درخواست ایجکس بود، پاسخ HTML می‌دهد
if (isset($_GET['link']) && !empty($_GET['link'])) {
  $url = $_GET['link'];
  $jsonContent = @file_get_contents($url);
  if ($jsonContent === false) {
    die("خطا در دریافت داده از لینک");
  }

  $data = json_decode($jsonContent, true);
  if ($data === null) {
    die("خطا در تبدیل JSON به آرایه");
  }

  if (!isset($data['remarks'])) {
    die("کلید 'remarks' وجود ندارد");
  }

  $remark = $data['remarks'];
  $volumeThreshold = 3;
  $daysThreshold = 2;

  if (strpos($remark, '⛔️N/A') !== false) {
    $sizeText = 'ترافیک شما به اتمام رسیده';
    $daysText = 'زمان شما به اتمام رسیده';
    $sizeColor = '#dc2626'; // red-600
    $daysColor = '#dc2626';
  } else {
    $lastDashPos = strrpos($remark, '-');
    $secondLastDashPos = strrpos($remark, '-', $lastDashPos - strlen($remark) - 1);
    $afterSecondDash = substr($remark, $secondLastDashPos + 1);
    $parts = explode('-', $afterSecondDash);

    // حجم فقط قسمت صحیح
    $size = $parts[0];
    preg_match('/([\d\.]+)/', $size, $sizeMatch);
    $sizeValue = isset($sizeMatch[1]) ? intval(floatval($sizeMatch[1])) : 0;
    $sizeText = 'ترافیک باقی مانده : ' . $sizeValue . ' گیگابایت';
    $sizeColor = ($sizeValue < $volumeThreshold) ? '#dc2626' : '#16a34a'; // red-600 : green-600

    // روز باقی مانده
    preg_match('/(\d+)D/', $parts[1], $dayMatch);
    $daysValue = isset($dayMatch[1]) ? intval($dayMatch[1]) : 0;
    $daysText = 'زمان باقی مانده : ' . $daysValue . ' روز';
    $daysColor = ($daysValue < $daysThreshold) ? '#dc2626' : '#2563eb'; // red-600 : blue-600
  }

  // خروجی HTML
  echo "<div class=' my-2 text-lg' style='color: $sizeColor;'><span>📊</span> $sizeText</div>";
  echo "<div class=' my-2 text-lg' style='color: $daysColor;'><span>⏳</span> $daysText</div>";
  exit;
}
?>

<!DOCTYPE html>
<html lang="fa" dir="rtl">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>مشاهده ترافیک</title>
  <link rel="stylesheet" href="./public/css/output.css">
  <link href="https://fonts.googleapis.com/css2?family=Vazirmatn:wght@400;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="./public/css/style.css">



</head>

<body class="min-h-screen flex items-center justify-center bg-gradient-to-br from-gray-100 to-gray-200">

  <!-- Loading overlay -->
  <div id="loadingOverlay" class="fixed inset-0 flex items-center justify-center bg-white z-50">
    <div class="text-center">
      <svg class="animate-spin h-10 w-10 text-blue-600 mx-auto mb-2" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
      </svg>
      <p class="text-gray-700 font-medium">در حال بارگذاری...</p>
    </div>
  </div>

  <div id="mainBox" class="bg-white shadow-lg p-6 w-full max-w-md text-center opacity-0 transition-opacity duration-500">
    <h2 class="text-2xl  text-gray-700 mb-6">مشاهده ترافیک سرویس</h2>

    <div class="mb-4">
      <input type="text" id="urlInput"
        class="w-full border border-gray-300 p-2 text-center focus:outline-none focus:ring-2 focus:ring-blue-400"
        placeholder="لینک اختصاصی اشتراک خود را وارد کنید">
    </div>
    <div id="result" class="mt-4 mb-2 border border-gray-300 rounded-sm"></div>

    <div class="flex flex-wrap gap-3 w-full">
      <!-- دو دکمه اول، هر کدوم نصف عرض -->
      <button class="w-full px-4 py-2 bg-green-600 text-white hover:bg-green-700 transition" onclick="checkTraffic()">مشاهده ترافیک و زمان</button>
      <button class="w-full px-4 py-2 bg-blue-600 text-white hover:bg-blue-700 transition" onclick="refreshTraffic()">بروزرسانی اطلاعات</button>

      <!-- دکمه سوم، کل عرض -->
      <button class="w-full px-4 py-2 bg-red-600 text-white hover:bg-red-700 transition" onclick="clearLink()">پاک کردن لینک</button>
    </div>

  </div>

  <script>
    document.addEventListener("DOMContentLoaded", function() {
      const savedLink = localStorage.getItem("userLink");
      if (savedLink) {
        document.getElementById('urlInput').value = savedLink;
        checkTraffic();
      }

      // لودینگ رو مخفی و mainBox رو نمایش بده
      const loadingOverlay = document.getElementById('loadingOverlay');
      const mainBox = document.getElementById('mainBox');
      loadingOverlay.style.display = 'none';
      mainBox.classList.remove('opacity-0');
      mainBox.classList.add('opacity-100');
    });

    function checkTraffic(showAlert = false) {
      let url = document.getElementById('urlInput').value;
      if (!url) {
        alert('لطفاً لینک را وارد کنید');
        return;
      }

      localStorage.setItem("userLink", url);

      fetch('?link=' + encodeURIComponent(url))
        .then(response => response.text())
        .then(data => {
          document.getElementById('result').innerHTML = data;
          if (showAlert) {
            alert("اطلاعات با موفقیت بروزرسانی شد ✅");
          }
        })
        .catch(err => {
          document.getElementById('result').innerHTML = '<div class="text-red-600 ">خطا در دریافت اطلاعات</div>';
          console.error(err);
        });
    }

    function refreshTraffic() {
      checkTraffic(true);
    }

    function clearLink() {
      localStorage.removeItem("userLink");
      document.getElementById('urlInput').value = '';
      document.getElementById('result').innerHTML = '';
    }
  </script>

</body>

</html>