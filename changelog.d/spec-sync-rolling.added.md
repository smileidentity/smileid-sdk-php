- Every job-submitting method takes an optional `deviceDetails` argument, a
  list of `['name' => 'ip', 'value' => '102.89.1.10']` entries describing the
  end user's device as your server saw it. Smile ID reads only the `ip`
  entry. It is sent as the `device_details` part, and you send either it or
  `metadata`, not both. Covers `enhancedKyc`, `basicKyc`, `phone`, `address`,
  `aml` (`oneTime`, `oneTimeSync`, `monitoring`), `biometricKyc`, `biometric`
  (`enroll`, `authenticate`, `compare`) and `documents` (`verify`,
  `verifyEnhanced`, `verifyResidency`).
- `EnhancedKycResult` (from `enhancedKyc->verifySync`) exposes `deviceSignals`,
  with the IP address sent in `device_details` and where it was. The same
  `device_signals.device_details` is now returned by `basicKyc->verifySync`
  and `aml->oneTimeSync` in their `deviceSignals`.
