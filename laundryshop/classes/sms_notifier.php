<?php
class SmsNotifier {
    private $sid;
    private $token;
    private $from;

    public function __construct($sid = null, $token = null, $from = null) {
        $this->sid = $sid ?? TWILIO_ACCOUNT_SID ?? null;
        $this->token = $token ?? TWILIO_AUTH_TOKEN ?? null;
        $this->from = $from ?? TWILIO_FROM ?? null;
    }

    public function enabled() {
        return !empty($this->sid) && !empty($this->token) && !empty($this->from) && ENABLE_TWILIO_SMS;
    }

    public function send($to, $message) {
        if (!$this->enabled()) {
            error_log('SmsNotifier: not enabled');
            return false;
        }
        $url = 'https://api.twilio.com/2010-04-01/Accounts/' . $this->sid . '/Messages.json';
        $post = http_build_query([ 'To' => $to, 'From' => $this->from, 'Body' => $message ]);
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $post);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_USERPWD, $this->sid . ':' . $this->token);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        $result = curl_exec($ch);
        $http_status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        if ($result === false) {
            error_log('SmsNotifier curl_error: ' . curl_error($ch));
            curl_close($ch);
            return false;
        }
        curl_close($ch);
        if ($http_status >= 200 && $http_status < 300) {
            return true;
        } else {
            error_log('SmsNotifier response status: ' . $http_status . ' body: ' . $result);
            return false;
        }
    }
}

?>
