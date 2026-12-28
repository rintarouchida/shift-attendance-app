<?php

return [
    'boolean' => ':attributeは、はい・いいえのどちらかを選択してください。',
    'confirmed' => ':attributeが、確認のために入力したものと違います。',
    'current_password' => 'パスワードがまちがっています。',
    'date' => ':attributeには正しい日付を入力してください。',
    'date_format' => ':attributeには正しい日付を入力してください。',
    'digits' => ':attributeは:digits桁の数字で入力してください。',
    'email' => ':attributeには正しいメールアドレスを入力してください。',
    'enum' => '選択した:attributeは正しくありません。',
    'exists' => '選択した:attributeは正しくありません。',
    'in' => '選択した:attributeは正しくありません。',
    'integer' => ':attributeは、小数を使わずに数字で入力してください。',
    'max' => [
        'numeric' => ':attributeは:max以下で入力してください。',
        'string' => ':attributeは:max文字以内で入力してください。',
    ],
    'min' => [
        'numeric' => ':attributeは:min以上で入力してください。',
        'string' => ':attributeは:min文字以上で入力してください。',
    ],
    'password' => [
        'letters' => ':attributeにはアルファベットを入れてください。',
        'mixed' => ':attributeにはアルファベットの大文字と小文字を両方入れてください。',
        'numbers' => ':attributeには数字を入れてください。',
        'symbols' => ':attributeには記号（!や?など）を入れてください。',
        'uncompromised' => 'この:attributeは、ほかのサービスから外にもれたことがあり、危険です。別のものにしてください。',
    ],
    'required' => ':attributeを入力してください。',
    'string' => ':attributeには文字を入力してください。',
    'unique' => 'この:attributeはすでに使われています。',

    'attributes' => [
        'email' => 'メールアドレス',
        'name' => '氏名',
        'password' => 'パスワード',
        'current_password' => '現在のパスワード',
        'deadline' => '締め切り',
        'role' => '役割',
        'amount' => '時給',
        'effective_from' => '指定した時給の適用開始日',
        'pin' => '暗証番号',
    ],
];
