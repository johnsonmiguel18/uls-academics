<?php

return [

    /*
    | Content-Security-Policy mode. false (the default): the policy is enforced, as needed for an A+ on
    | securityheaders.com (a report-only policy does not count). true: browsers only report violations
    | (in the console) and block nothing, for checking a change to the policy before enforcing it.
    */
    'csp_report_only' => (bool) env('CSP_REPORT_ONLY', false),

    /*
    | Proxies in front of the site (load balancer, Cloudflare, a reverse proxy): "*" for any,
    | or a comma-separated list of IP addresses or ranges. Needed so Laravel sees the visitor's
    | IP and knows when the visit came over HTTPS (secure cookies, HSTS, links). Empty: none.
    */
    'trusted_proxies' => env('TRUSTED_PROXIES'),

];
