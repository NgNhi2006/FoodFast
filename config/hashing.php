<?php
return [
    'driver' => 'argon2id',
    'argon' => ['memory'=>65536, 'threads'=>1, 'time'=>4, 'verify'=>false],
    'bcrypt' => ['rounds'=>12, 'verify'=>true],
];
