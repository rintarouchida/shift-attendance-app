<?php

return [
    'boolean' => ':attributeは、はい・いいえで指定してください。',
    'confirmed' => ':attributeが確認用の入力と一致しません。',
    'current_password' => 'パスワードが正しくありません。',
    'date' => ':attributeには正しい日付を入力してください。',
    'date_format' => ':attributeには正しい日付を入力してください。',
    'digits' => ':attributeは:digits桁の数字で入力してください。',
    'email' => ':attributeには正しいメールアドレスを入力してください。',
    'enum' => '選択した:attributeは正しくありません。',
    'exists' => '選択した:attributeは正しくありません。',
    'in' => '選択した:attributeは正しくありません。',
    'integer' => ':attributeには整数を入力してください。',
    'max' => [
        'numeric' => ':attributeは:max以下で入力してください。',
        'string' => ':attributeは:max文字以内で入力してください。',
    ],
    'min' => [
        'numeric' => ':attributeは:min以上で入力してください。',
        'string' => ':attributeは:min文字以上で入力してください。',
    ],
    'password' => [
        'letters' => ':attributeには文字を含めてください。',
        'mixed' => ':attributeには大文字と小文字を含めてください。',
        'numbers' => ':attributeには数字を含めてください。',
        'symbols' => ':attributeには記号を含めてください。',
        'uncompromised' => 'この:attributeは漏えいが確認されています。別のものを設定してください。',
    ],
    'required' => ':attributeを入力してください。',
    'string' => ':attributeには文字列を入力してください。',
    'unique' => 'この:attributeはすでに使われています。',

    'attributes' => [
        'email' => 'メールアドレス',
        'name' => '氏名',
        'password' => 'パスワード',
        'current_password' => '現在のパスワード',
        'deadline' => '締め切り',
        'role' => 'ロール',
        'amount' => '時給',
        'effective_from' => '適用開始日',
        'pin' => 'PIN',
    ],
];
