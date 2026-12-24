<?php
http_response_code(403);
header('Content-Type: text/plain; charset=UTF-8');
header('Cache-Control: no-store');
echo \LeadMax\TrackYourStats\User\AffiliateSignUp::REGISTRATION_CLOSED;
