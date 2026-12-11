<?php
return ['release_enabled'=>(bool)env('HIVAD_RELEASE_ENABLED',false),'demo_mode'=>(bool)env('HIVAD_DEMO_MODE',false),'otp_driver'=>env('HIVAD_OTP_DRIVER','disabled'),'sms_endpoint'=>env('HIVAD_SMS_ENDPOINT'),'sms_token'=>env('HIVAD_SMS_TOKEN'),'consultation_enabled'=>(bool)env('HIVAD_CONSULTATION_ENABLED',false),'consultation_webhook_url'=>env('HIVAD_CONSULTATION_WEBHOOK_URL')];
