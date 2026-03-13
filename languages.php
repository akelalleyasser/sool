<?php
// =====================================================
// ملف اللغات - يدعم 6 لغات
// =====================================================

// بدء الجلسة إذا لم تكن موجودة
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// تعيين اللغة الافتراضية
if (!isset($_SESSION['lang'])) {
    $_SESSION['lang'] = 'ar'; // العربية افتراضياً
}

// تغيير اللغة
if (isset($_GET['lang'])) {
    $allowed_langs = ['ar', 'en', 'de', 'fr', 'hi', 'tr'];
    if (in_array($_GET['lang'], $allowed_langs)) {
        $_SESSION['lang'] = $_GET['lang'];
    }
    // إعادة توجيه لإزالة parameter من الرابط
    header("Location: " . strtok($_SERVER["REQUEST_URI"], '?'));
    exit;
}

// تعيين اتجاه الصفحة حسب اللغة
$dir = in_array($_SESSION['lang'], ['ar']) ? 'rtl' : 'ltr';

// =====================================================
// مصفوفة الترجمات
// =====================================================

$lang = [];

if ($_SESSION['lang'] == 'ar') {
    // ========== العربية ==========
    $lang['site_name'] = 'SOL';
    $lang['dashboard'] = 'الرئيسية';
    $lang['markets'] = 'الأسواق';
    $lang['investment'] = 'الاستثمار';
    $lang['records'] = 'السجلات';
    $lang['account'] = 'حسابي';
    $lang['notifications'] = 'الإشعارات';
    $lang['messages'] = 'الرسائل';
    $lang['deposit'] = 'إيداع';
    $lang['withdraw'] = 'سحب';
    $lang['transfer'] = 'تحويل';
    $lang['logout'] = 'تسجيل خروج';
    $lang['login'] = 'تسجيل الدخول';
    $lang['register'] = 'حساب جديد';
    $lang['welcome'] = 'مرحباً بك';
    $lang['balance'] = 'الرصيد الحالي';
    $lang['total_profit'] = 'إجمالي الأرباح';
    $lang['pending_profit'] = 'أرباح معلقة';
    $lang['withdrawn_profit'] = 'أرباح مسحوبة';
    $lang['referral_count'] = 'عدد الإحالات';
    $lang['referral_earnings'] = 'أرباح الإحالات';
    $lang['copy'] = 'نسخ';
    $lang['save'] = 'حفظ';
    $lang['cancel'] = 'إلغاء';
    $lang['settings'] = 'الإعدادات';
    $lang['language'] = 'اللغة';
    $lang['theme'] = 'المظهر';
    $lang['dark_mode'] = 'الوضع الداكن';
    $lang['light_mode'] = 'الوضع الفاتح';
    $lang['select_language'] = 'اختر اللغة';
    $lang['arabic'] = 'العربية';
    $lang['english'] = 'الإنجليزية';
    $lang['german'] = 'الألمانية';
    $lang['french'] = 'الفرنسية';
    $lang['hindi'] = 'الهندية';
    $lang['turkish'] = 'التركية';
    
} elseif ($_SESSION['lang'] == 'en') {
    // ========== English ==========
    $lang['site_name'] = 'SOL';
    $lang['dashboard'] = 'Dashboard';
    $lang['markets'] = 'Markets';
    $lang['investment'] = 'Investment';
    $lang['records'] = 'Records';
    $lang['account'] = 'Account';
    $lang['notifications'] = 'Notifications';
    $lang['messages'] = 'Messages';
    $lang['deposit'] = 'Deposit';
    $lang['withdraw'] = 'Withdraw';
    $lang['transfer'] = 'Transfer';
    $lang['logout'] = 'Logout';
    $lang['login'] = 'Login';
    $lang['register'] = 'Register';
    $lang['welcome'] = 'Welcome';
    $lang['balance'] = 'Current Balance';
    $lang['total_profit'] = 'Total Profit';
    $lang['pending_profit'] = 'Pending Profit';
    $lang['withdrawn_profit'] = 'Withdrawn Profit';
    $lang['referral_count'] = 'Referrals';
    $lang['referral_earnings'] = 'Referral Earnings';
    $lang['copy'] = 'Copy';
    $lang['save'] = 'Save';
    $lang['cancel'] = 'Cancel';
    $lang['settings'] = 'Settings';
    $lang['language'] = 'Language';
    $lang['theme'] = 'Theme';
    $lang['dark_mode'] = 'Dark Mode';
    $lang['light_mode'] = 'Light Mode';
    $lang['select_language'] = 'Select Language';
    $lang['arabic'] = 'Arabic';
    $lang['english'] = 'English';
    $lang['german'] = 'German';
    $lang['french'] = 'French';
    $lang['hindi'] = 'Hindi';
    $lang['turkish'] = 'Turkish';
    
} elseif ($_SESSION['lang'] == 'de') {
    // ========== German / Deutsch ==========
    $lang['site_name'] = 'SOL';
    $lang['dashboard'] = 'Dashboard';
    $lang['markets'] = 'Märkte';
    $lang['investment'] = 'Investition';
    $lang['records'] = 'Aufzeichnungen';
    $lang['account'] = 'Konto';
    $lang['notifications'] = 'Benachrichtigungen';
    $lang['messages'] = 'Nachrichten';
    $lang['deposit'] = 'Einzahlen';
    $lang['withdraw'] = 'Abheben';
    $lang['transfer'] = 'Überweisen';
    $lang['logout'] = 'Abmelden';
    $lang['login'] = 'Anmelden';
    $lang['register'] = 'Registrieren';
    $lang['welcome'] = 'Willkommen';
    $lang['balance'] = 'Guthaben';
    $lang['total_profit'] = 'Gesamtgewinn';
    $lang['pending_profit'] = 'Ausstehender Gewinn';
    $lang['withdrawn_profit'] = 'Abgehobener Gewinn';
    $lang['referral_count'] = 'Empfehlungen';
    $lang['referral_earnings'] = 'Empfehlungserträge';
    $lang['copy'] = 'Kopieren';
    $lang['save'] = 'Speichern';
    $lang['cancel'] = 'Abbrechen';
    $lang['settings'] = 'Einstellungen';
    $lang['language'] = 'Sprache';
    $lang['theme'] = 'Design';
    $lang['dark_mode'] = 'Dunkelmodus';
    $lang['light_mode'] = 'Hellmodus';
    $lang['select_language'] = 'Sprache wählen';
    $lang['arabic'] = 'Arabisch';
    $lang['english'] = 'Englisch';
    $lang['german'] = 'Deutsch';
    $lang['french'] = 'Französisch';
    $lang['hindi'] = 'Hindi';
    $lang['turkish'] = 'Türkisch';
    
} elseif ($_SESSION['lang'] == 'fr') {
    // ========== French / Français ==========
    $lang['site_name'] = 'SOL';
    $lang['dashboard'] = 'Tableau de bord';
    $lang['markets'] = 'Marchés';
    $lang['investment'] = 'Investissement';
    $lang['records'] = 'Registres';
    $lang['account'] = 'Compte';
    $lang['notifications'] = 'Notifications';
    $lang['messages'] = 'Messages';
    $lang['deposit'] = 'Déposer';
    $lang['withdraw'] = 'Retirer';
    $lang['transfer'] = 'Transférer';
    $lang['logout'] = 'Déconnexion';
    $lang['login'] = 'Connexion';
    $lang['register'] = 'S\'inscrire';
    $lang['welcome'] = 'Bienvenue';
    $lang['balance'] = 'Solde actuel';
    $lang['total_profit'] = 'Profit total';
    $lang['pending_profit'] = 'Profit en attente';
    $lang['withdrawn_profit'] = 'Profit retiré';
    $lang['referral_count'] = 'Références';
    $lang['referral_earnings'] = 'Gains de parrainage';
    $lang['copy'] = 'Copier';
    $lang['save'] = 'Enregistrer';
    $lang['cancel'] = 'Annuler';
    $lang['settings'] = 'Paramètres';
    $lang['language'] = 'Langue';
    $lang['theme'] = 'Thème';
    $lang['dark_mode'] = 'Mode sombre';
    $lang['light_mode'] = 'Mode clair';
    $lang['select_language'] = 'Choisir la langue';
    $lang['arabic'] = 'Arabe';
    $lang['english'] = 'Anglais';
    $lang['german'] = 'Allemand';
    $lang['french'] = 'Français';
    $lang['hindi'] = 'Hindi';
    $lang['turkish'] = 'Turc';
    
} elseif ($_SESSION['lang'] == 'hi') {
    // ========== Hindi / हिन्दी ==========
    $lang['site_name'] = 'एसओएल';
    $lang['dashboard'] = 'डैशबोर्ड';
    $lang['markets'] = 'बाजार';
    $lang['investment'] = 'निवेश';
    $lang['records'] = 'रिकॉर्ड';
    $lang['account'] = 'खाता';
    $lang['notifications'] = 'सूचनाएं';
    $lang['messages'] = 'संदेश';
    $lang['deposit'] = 'जमा करें';
    $lang['withdraw'] = 'निकासी';
    $lang['transfer'] = 'स्थानांतरण';
    $lang['logout'] = 'लॉग आउट';
    $lang['login'] = 'लॉग इन';
    $lang['register'] = 'पंजीकरण';
    $lang['welcome'] = 'स्वागत है';
    $lang['balance'] = 'वर्तमान शेष';
    $lang['total_profit'] = 'कुल लाभ';
    $lang['pending_profit'] = 'लंबित लाभ';
    $lang['withdrawn_profit'] = 'निकाला गया लाभ';
    $lang['referral_count'] = 'रेफरल';
    $lang['referral_earnings'] = 'रेफरल कमाई';
    $lang['copy'] = 'कॉपी करें';
    $lang['save'] = 'सहेजें';
    $lang['cancel'] = 'रद्द करें';
    $lang['settings'] = 'सेटिंग्स';
    $lang['language'] = 'भाषा';
    $lang['theme'] = 'थीम';
    $lang['dark_mode'] = 'डार्क मोड';
    $lang['light_mode'] = 'लाइट मोड';
    $lang['select_language'] = 'भाषा चुनें';
    $lang['arabic'] = 'अरबी';
    $lang['english'] = 'अंग्रेज़ी';
    $lang['german'] = 'जर्मन';
    $lang['french'] = 'फ्रेंच';
    $lang['hindi'] = 'हिन्दी';
    $lang['turkish'] = 'तुर्की';
    
} elseif ($_SESSION['lang'] == 'tr') {
    // ========== Turkish / Türkçe ==========
    $lang['site_name'] = 'SOL';
    $lang['dashboard'] = 'Kontrol Paneli';
    $lang['markets'] = 'Piyasalar';
    $lang['investment'] = 'Yatırım';
    $lang['records'] = 'Kayıtlar';
    $lang['account'] = 'Hesap';
    $lang['notifications'] = 'Bildirimler';
    $lang['messages'] = 'Mesajlar';
    $lang['deposit'] = 'Yatırma';
    $lang['withdraw'] = 'Çekme';
    $lang['transfer'] = 'Transfer';
    $lang['logout'] = 'Çıkış';
    $lang['login'] = 'Giriş';
    $lang['register'] = 'Kayıt Ol';
    $lang['welcome'] = 'Hoş Geldiniz';
    $lang['balance'] = 'Mevcut Bakiye';
    $lang['total_profit'] = 'Toplam Kar';
    $lang['pending_profit'] = 'Bekleyen Kar';
    $lang['withdrawn_profit'] = 'Çekilen Kar';
    $lang['referral_count'] = 'Referanslar';
    $lang['referral_earnings'] = 'Referans Kazançları';
    $lang['copy'] = 'Kopyala';
    $lang['save'] = 'Kaydet';
    $lang['cancel'] = 'İptal';
    $lang['settings'] = 'Ayarlar';
    $lang['language'] = 'Dil';
    $lang['theme'] = 'Tema';
    $lang['dark_mode'] = 'Koyu Mod';
    $lang['light_mode'] = 'Açık Mod';
    $lang['select_language'] = 'Dil Seçin';
    $lang['arabic'] = 'Arapça';
    $lang['english'] = 'İngilizce';
    $lang['german'] = 'Almanca';
    $lang['french'] = 'Fransızca';
    $lang['hindi'] = 'Hintçe';
    $lang['turkish'] = 'Türkçe';
}

// دالة مساعدة للترجمة
function __($key) {
    global $lang;
    return isset($lang[$key]) ? $lang[$key] : $key;
}
?>