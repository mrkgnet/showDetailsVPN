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
    $sizeText = ' ترافیک باقی مانده' . " : " . $sizeValue . " " . " گیگابایت";
    $sizeColor = ($sizeValue < $volumeThreshold) ? '#dc2626' : '#16a34a'; // red-600 : green-600

    // روز باقی مانده
    preg_match('/(\d+)D/', $parts[1], $dayMatch);
    $daysValue = isset($dayMatch[1]) ? intval($dayMatch[1]) : 0;
    $daysText = ' زمان باقی مانده' . " : " . $daysValue . " " . "روز";
    $daysColor = ($daysValue < $daysThreshold) ? '#dc2626' : '#2563eb'; // red-600 : blue-600
  }

  // خروجی HTML
  echo "<div class='font-bold my-2 text-lg' style='color: $sizeColor;'><span>📊</span> $sizeText</div>";
  echo "<div class='font-bold my-2 text-lg' style='color: $daysColor;'><span>⏳</span> $daysText</div>";
  exit;
}
?>

<!DOCTYPE html>
<html lang="fa" dir="rtl">

<head>
  <meta charset="UTF-8">
  <title>مشاهده ترافیک</title>
  <link rel="stylesheet" href="./public/css/output.css">
  <link href="https://fonts.googleapis.com/css2?family=Vazirmatn:wght@400;700&display=swap" rel="stylesheet">
  <style>
    body {
      font-family: 'Vazirmatn', Tahoma, sans-serif;
    }
  </style>
</head>

<body class="min-h-screen flex items-center justify-center bg-gradient-to-br from-gray-100 to-gray-200">

  <div id="mainBox" class="bg-white shadow-lg rounded-xl p-6 w-full max-w-md text-center">
    <h2 class="text-2xl font-bold text-gray-700 mb-6">مشاهده ترافیک سرویس</h2>

    <div class="mb-4">
      <input type="text" id="urlInput"
        class="w-full border border-gray-300 rounded-md p-2 text-center focus:outline-none focus:ring-2 focus:ring-blue-400"
        placeholder="لینک JSON را وارد کنید">
    </div>

    <div class="flex flex-wrap justify-center gap-3">
      <button class="px-4 py-2 bg-green-600 text-white rounded-md hover:bg-green-700 transition" onclick="checkTraffic()">مشاهده ترافیک</button>
      <button class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700 transition" onclick="refreshTraffic()">بروزرسانی</button>
      <button class="px-4 py-2 bg-red-600 text-white rounded-md hover:bg-red-700 transition" onclick="clearLink()">پاک کردن لینک</button>
    </div>

    <div id="result" class="mt-6"></div>
  </div>

  <script>
    document.addEventListener("DOMContentLoaded", function() {
      const savedLink = localStorage.getItem("userLink");
      if (savedLink) {
        document.getElementById('urlInput').value = savedLink;
        checkTraffic();
      }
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
          document.getElementById('result').innerHTML = '<div class="text-red-600 font-bold">خطا در دریافت اطلاعات</div>';
          console.error(err);
        });
    }

    function refreshTraffic() {
      checkTraffic(true); // با alert
    }

    function clearLink() {
      localStorage.removeItem("userLink");
      document.getElementById('urlInput').value = '';
      document.getElementById('result').innerHTML = '';
    }
  </script>
</body>

</html>