<?php
// Ders Listesi - Yazılım Mühendisliği Müfredatı
// Format: 'Ders Kodu' => 'Ders Adı'

$subjects = [
    // Atatürk İlkeleri ve İnkılap Tarihi
    'AIT101' => 'Atatürk İlkeleri ve İnkılap Tarihi I',
    'AIT102' => 'Atatürk İlkeleri ve İnkılap Tarihi II',
    
    // Akademik Okuma ve Yazma
    'ENG201' => 'Akademik Okuma ve Yazma Becerileri',
    
    // Fizik
    'FIZ101' => 'Fizik I',
    'FIZ102' => 'Fizik II',
    
    // İngilizce
    'ING101' => 'Yabancı Dil I (İngilizce I)',
    'ING102' => 'Yabancı Dil I (İngilizce II)',
    
    // Kimya
    'KIM105' => 'Genel Kimya',
    
    // Matematik
    'MAT101' => 'Analiz I',
    'MAT102' => 'Analiz II',
    'MAT112' => 'Lineer Cebir',
    'MAT201' => 'Diferansiyel Denklemler',
    'MAT312' => 'Olasılık ve İstatistik',
    
    // Türkçe
    'TUR101' => 'Türkçe I: Yazılı Anlatım',
    'TUR102' => 'Türkçe II: Sözlü Anlatım',
    
    // Yazılım Mühendisliği Dersleri
    'YMP100' => 'Yazılım Mühendisliğine Yönlendirme',
    'YMP103' => 'Programlamaya Giriş',
    'YMP104' => 'Nesneye Yönelimli Programlama I',
    'YMP144' => 'Diskrit Yapılar',
    'YMP200' => 'Staj I',
    'YMP203' => 'Yazılım Mühendisliğine Giriş',
    'YMP206' => 'Yazılım Belirtim ve Tasarım',
    'YMP241' => 'Sayısal Mantık Sistemleri',
    'YMP242' => 'Nesneye Yönelimli Programlama II',
    'YMP243' => 'Veri Yapılar ve Algoritmalar',
    'YMP244' => 'Veri Tabanı Yönetim Sistemleri',
    'YMP246' => 'Bilgisayar Mimarisi ve Organizasyonu',
    'YMP300' => 'Staj II',
    'YMP301' => 'Yazılım Mimarisi',
    'YMP302' => 'Yazılım Gereksinimi Analizi',
    'YMP304' => 'Yazılım Kalite Güvencesi ve Sınama',
    'YMP305' => 'İnsan Bilgisayar Etkileşimi',
    'YMP307' => 'İnternet Programcılığı I',
    'YMP341' => 'Programlama Dilleri Kavramı',
    'YMP344' => 'Veri İletişimi ve Ağlar',
    'YMP345' => 'İşletim Sistemleri',
    
    // Teknik Olmayan Seçmeli Dersler
    'NTE1' => 'Teknik Olmayan Seçmeli Ders I',
    'NTE2' => 'Teknik Olmayan Seçmeli Ders II',
    'NTE3' => 'Teknik Olmayan Seçmeli Ders III',
    
    // Diğer
    'DIGER' => 'Diğer'
];

// Ders koduna göre sıralı liste (select option'lar için)
function getSubjectsList() {
    global $subjects;
    return $subjects;
}

// Ders kodunu alıp tam adını döndürür
function getSubjectName($code) {
    global $subjects;
    return $subjects[$code] ?? $code;
}

// Ders adını alıp kodu döndürür (ters arama)
function getSubjectCode($name) {
    global $subjects;
    $key = array_search($name, $subjects);
    return $key !== false ? $key : $name;
}

// Ders kodunu ve adını birlikte döndürür (gösterim için)
// Eski kayıtlarla uyumluluk için hem kod hem de ad ile çalışır
function getSubjectDisplay($codeOrName) {
    global $subjects;
    
    // Eğer kod ise (array key'de varsa)
    if (isset($subjects[$codeOrName])) {
        return "$codeOrName - " . $subjects[$codeOrName];
    }
    
    // Eğer ad ise (array value'da varsa)
    $key = array_search($codeOrName, $subjects);
    if ($key !== false) {
        return "$key - $codeOrName";
    }
    
    // Hiçbiri değilse olduğu gibi döndür
    return $codeOrName;
}
?>

