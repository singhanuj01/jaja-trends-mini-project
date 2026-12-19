<?php

namespace App\Enums;

interface SmsTemplate
{
    const ORDERED = '66892463d6fc0565b0701ae2';
    const FORGOT = 'forgotPassword';
    const CONTACT = 'contact';
    const PAYMENT_SUCCESS = 'payment';
    const PRODUCT_SHIPPED = 'shipped';
    const READY_TO_SHIP = 'readyToShip';
    const OTP = 'otp';
}
