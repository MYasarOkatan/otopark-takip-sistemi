<?php
declare(strict_types=1);
require __DIR__ . '/mail_config.php';

/** Gmail SMTP (SSL 465) ile düz metin e-posta gönderir. */
function send_mail(string $to, string $subject, string $body): bool
{
    $s = @stream_socket_client('ssl://smtp.gmail.com:465', $no, $err, 15);
    if (!$s) { error_log("SMTP baglanti: $err"); return false; }
    stream_set_timeout($s, 15);
    $cmd = function (?string $line, string $code) use ($s): bool {
        if ($line !== null) fwrite($s, $line . "\r\n");
        do { $r = fgets($s, 600); } while ($r !== false && ($r[3] ?? '') === '-');
        if ($r === false || !str_starts_with($r, $code)) { error_log('SMTP yanit: ' . $r); return false; }
        return true;
    };
    $msg = 'From: OTS Otopark <' . SMTP_USER . ">\r\nTo: <$to>\r\nSubject: =?UTF-8?B?" . base64_encode($subject)
        . "?=\r\nDate: " . date('r') . "\r\nMIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\n"
        . "Content-Transfer-Encoding: base64\r\n\r\n" . chunk_split(base64_encode($body)) . '.';
    $ok = $cmd(null, '220') && $cmd('EHLO localhost', '250') && $cmd('AUTH LOGIN', '334')
        && $cmd(base64_encode(SMTP_USER), '334') && $cmd(base64_encode(str_replace(' ', '', SMTP_PASS)), '235')
        && $cmd('MAIL FROM:<' . SMTP_USER . '>', '250') && $cmd("RCPT TO:<$to>", '250')
        && $cmd('DATA', '354') && $cmd($msg, '250');
    fclose($s);
    return $ok;
}
