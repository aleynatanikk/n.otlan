<?php
// KKTC Üniversiteleri
$universities = [
    'Yakın Doğu Üniversitesi' => [
        'Bilgisayar Mühendisliği',
        'Yazılım Mühendisliği',
        'Elektrik-Elektronik Mühendisliği',
        'Endüstri Mühendisliği',
        'Makine Mühendisliği',
        'İnşaat Mühendisliği',
        'Mimarlık',
        'İç Mimarlık',
        'Tıp',
        'Diş Hekimliği',
        'Eczacılık',
        'Hukuk',
        'İktisat',
        'İşletme',
        'Siyaset Bilimi',
        'Uluslararası İlişkiler',
        'Psikoloji',
        'Sosyoloji',
        'Eğitim Bilimleri',
        'Güzel Sanatlar',
        'İletişim',
        'Turizm ve Otelcilik',
        'Diğer'
    ],
    'Doğu Akdeniz Üniversitesi' => [
        'Bilgisayar Mühendisliği',
        'Yazılım Mühendisliği',
        'Elektrik-Elektronik Mühendisliği',
        'Endüstri Mühendisliği',
        'Makine Mühendisliği',
        'İnşaat Mühendisliği',
        'Mimarlık',
        'İç Mimarlık',
        'Tıp',
        'Diş Hekimliği',
        'Eczacılık',
        'Hukuk',
        'İktisat',
        'İşletme',
        'Siyaset Bilimi',
        'Uluslararası İlişkiler',
        'Psikoloji',
        'Eğitim Bilimleri',
        'Güzel Sanatlar',
        'İletişim',
        'Turizm ve Otelcilik',
        'Diğer'
    ],
    'Girne Üniversitesi' => [
        'Bilgisayar Mühendisliği',
        'Yazılım Mühendisliği',
        'Elektrik-Elektronik Mühendisliği',
        'Mimarlık',
        'İç Mimarlık',
        'Tıp',
        'Diş Hekimliği',
        'Hukuk',
        'İktisat',
        'İşletme',
        'Psikoloji',
        'Eğitim Bilimleri',
        'Güzel Sanatlar',
        'İletişim',
        'Turizm ve Otelcilik',
        'Diğer'
    ],
    'Lefke Avrupa Üniversitesi' => [
        'Bilgisayar Mühendisliği',
        'Yazılım Mühendisliği',
        'Elektrik-Elektronik Mühendisliği',
        'Mimarlık',
        'Tıp',
        'Diş Hekimliği',
        'Hukuk',
        'İktisat',
        'İşletme',
        'Psikoloji',
        'Eğitim Bilimleri',
        'İletişim',
        'Diğer'
    ],
    'Uluslararası Kıbrıs Üniversitesi' => [
        'Bilgisayar Mühendisliği',
        'Yazılım Mühendisliği',
        'Elektrik-Elektronik Mühendisliği',
        'Mimarlık',
        'Tıp',
        'Diş Hekimliği',
        'Hukuk',
        'İktisat',
        'İşletme',
        'Psikoloji',
        'Eğitim Bilimleri',
        'İletişim',
        'Diğer'
    ],
    'Kıbrıs İlim Üniversitesi' => [
        'Bilgisayar Mühendisliği',
        'Yazılım Mühendisliği',
        'Tıp',
        'Diş Hekimliği',
        'Hukuk',
        'İktisat',
        'İşletme',
        'Eğitim Bilimleri',
        'Diğer'
    ],
    'Diğer' => [
        'Diğer'
    ]
];

function getUniversities() {
    global $universities;
    return array_keys($universities);
}

function getDepartments($university) {
    global $universities;
    return $universities[$university] ?? ['Diğer'];
}
?>

