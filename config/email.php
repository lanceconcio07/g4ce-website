<?php
// ─── GMAIL SMTP EMAIL CONFIGURATION ─────────────────────────────────────

class GmailSMTP {
    private $host = 'smtp.gmail.com';
    private $port = 587;
    private $username = 'scholargrantgatid@gmail.com';
    private $password = 'zfxn usrs ktxh iotl'; // App Password
    private $socket;
    private $debug = false;
    
    private function log($msg) {
        if ($this->debug) {
            error_log("[GMAIL SMTP] $msg");
        }
    }
    
    private function read() {
        $response = '';
        stream_set_timeout($this->socket, 5);
        while ($line = fgets($this->socket, 512)) {
            $response .= $line;
            if (substr($line, 3, 1) == ' ') break;
        }
        $this->log("< " . trim($response));
        return $response;
    }
    
    private function write($cmd) {
        $this->log("> $cmd");
        fputs($this->socket, $cmd . "\r\n");
    }
    
    public function send($to, $subject, $message, $from, $fromName) {
        try {
            // Connect
            $this->socket = @stream_socket_client(
                "tcp://{$this->host}:{$this->port}",
                $errno, $errstr, 10,
                STREAM_CLIENT_CONNECT
            );
            
            if (!$this->socket) {
                $this->log("Connection failed: $errstr ($errno)");
                return false;
            }
            
            $this->log("Connected to {$this->host}:{$this->port}");
            
            // Read greeting
            $response = $this->read();
            if (strpos($response, '220') === false) {
                $this->log("Invalid greeting");
                return false;
            }
            
            // EHLO
            $this->write("EHLO " . gethostname());
            $response = $this->read();
            
            // STARTTLS
            $this->write("STARTTLS");
            $response = $this->read();
            if (strpos($response, '220') === false) {
                $this->log("STARTTLS failed");
                return false;
            }
            
            stream_socket_enable_crypto($this->socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
            $this->log("TLS enabled");
            
            // EHLO again after TLS
            $this->write("EHLO " . gethostname());
            $response = $this->read();
            
            // AUTH LOGIN
            $this->write("AUTH LOGIN");
            $this->read();
            
            // Username (base64)
            $this->write(base64_encode($this->username));
            $this->read();
            
            // Password (base64)
            $this->write(base64_encode($this->password));
            $response = $this->read();
            
            if (strpos($response, '235') === false) {
                $this->log("Authentication failed");
                return false;
            }
            $this->log("Authenticated");
            
            // MAIL FROM
            $this->write("MAIL FROM:<$from>");
            $this->read();
            
            // RCPT TO
            $this->write("RCPT TO:<$to>");
            $this->read();
            
            // DATA
            $this->write("DATA");
            $this->read();
            
            // Build message
            $headers = "From: $fromName <$from>\r\n";
            $headers .= "To: $to\r\n";
            $headers .= "Subject: $subject\r\n";
            $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
            $headers .= "Content-Transfer-Encoding: 8bit\r\n";
            $headers .= "X-Mailer: G4CE BPO System\r\n\r\n";
            
            // Send message
            fputs($this->socket, $headers . $message . "\r\n.\r\n");
            $response = $this->read();
            
            if (strpos($response, '250') === false) {
                $this->log("Send failed");
                return false;
            }
            
            $this->log("Email sent successfully to $to");
            
            // QUIT
            $this->write("QUIT");
            fclose($this->socket);
            return true;
            
        } catch (Exception $e) {
            $this->log("Exception: " . $e->getMessage());
            return false;
        }
    }
}

function sendEmail($to, $subject, $message, $from = 'scholargrantgatid@gmail.com', $fromName = 'G4CE BPO Services') {
    if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
        error_log("[EMAIL] Invalid email: $to");
        return false;
    }
    
    $smtp = new GmailSMTP();
    $result = $smtp->send($to, $subject, $message, $from, $fromName);
    
    if ($result) {
        error_log("[EMAIL SENT] To: $to | Subject: $subject | Time: " . date('Y-m-d H:i:s'));
    } else {
        error_log("[EMAIL FAILED] To: $to | Subject: $subject | Time: " . date('Y-m-d H:i:s'));
    }
    
    return $result;
}

function testEmail($testTo = 'scholargrantgatid@gmail.com') {
    $subject = "Test Email - G4CE BPO";
    $message = "Test message from G4CE BPO System.\n\nIf you see this, email is working!";
    return sendEmail($testTo, $subject, $message);
}
?>


