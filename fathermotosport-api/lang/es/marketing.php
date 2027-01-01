<?php

// Correos promocionales (plantilla emails/layouts/promocional). Los transaccionales no
// usan estos textos ni llevan enlace de baja.
return [
    'footer_reason' => 'Recibes este correo porque tienes una cuenta en FatherMotoSport.',
    'unsubscribe' => 'Darte de baja de las promociones',
    'visit_store' => 'Ver tienda',

    // Correo de cumpleaños (CorreoCumpleanos).
    'birthday' => [
        'subject' => '¡Feliz cumpleaños, :name! Tienes un regalo de FatherMotoSport',
        'subject_plain' => '¡Feliz cumpleaños! Tienes un regalo de FatherMotoSport',
        'preheader' => 'Celebramos contigo con un cupón de :percent de descuento.',
        'greeting' => '¡Feliz cumpleaños, :name!',
        'greeting_plain' => '¡Feliz cumpleaños!',
        'wish' => 'Te deseamos que este nuevo año te vaya todo mejor, en la ruta y fuera de ella.',
        'celebrate' => 'En FatherMotoSport celebramos contigo y queremos regalarte un cupón de descuento.',
        'coupon_label' => 'Tu cupón de cumpleaños',
        'discount' => ':percent de descuento en tu próxima compra',
        'expires' => 'Válido hasta el :date.',
        'button' => 'Quiero reclamar mi descuento',
        'personal' => 'Es personal y de un solo uso: úsalo con la sesión iniciada en tu cuenta.',
        'code_hint' => 'Si el botón no abre, escribe el código en el carrito.',
    ],

    // Aviso de descuento de categoría (CorreoAvisoDescuento). No es un cupón: el
    // descuento ya está aplicado en los precios de la web. Urgencia solo si hay fecha
    // de fin real: sin ella no se dice "por tiempo limitado".
    'category_discount' => [
        'subject_until' => ':category con :percent menos: solo hasta el :date',
        'subject' => ':category con :percent menos en FatherMotoSport',
        'preheader' => 'El descuento ya está aplicado en el precio, sin códigos: elige lo tuyo y paga menos.',
        'headline' => '-:percent en :category',
        'subtitle' => 'Protección y calidad para cada salida. El descuento ya está aplicado en el precio: no necesitas ningún código.',
        'valid_until' => 'Válido hasta el :date.',
        'except' => 'No incluye algunos productos.',
        'button' => 'Ver las ofertas en :category',
        'featured' => 'Destacados con descuento',
        'before' => 'Antes',
        'now' => 'Ahora',
        'view_product' => 'Ver producto',
        'store_link' => 'O mira toda la tienda',
        'secure_payment' => 'Pago seguro',
        'contact' => 'Escríbenos a :email',
    ],

    'popup_coupon' => [
        'footer_reason' => 'Recibes este correo porque pediste tu cupón de descuento en fathermotosport.com.',
        'bienvenida_subject' => 'Tu cupón de :percent está listo: :code',
        'bienvenida_preheader' => 'Guárdalo: vale para tu primera compra en FatherMotoSport.',
        'bienvenida_title' => '¡Ganaste :percent de descuento!',
        'bienvenida_text' => 'Gracias por sumarte a FatherMotoSport. Este es tu cupón para equiparte con cascos, guantes, botas y chaquetas para moto. Úsalo en tu primera compra.',
        'bienvenida_button' => 'Usar mi cupón',
        'recordatorio_subject' => 'Tu cupón de :percent vence pronto',
        'recordatorio_preheader' => 'Todavía puedes usar :code antes de que venza.',
        'recordatorio_title' => 'Tu :percent de descuento está por vencer',
        'recordatorio_text' => 'Tu cupón todavía no se usó. Si estabas dudando con una talla o el envío, escríbenos por WhatsApp y te ayudamos antes de que venza.',
        'recordatorio_button' => 'Aprovechar mi descuento',
        'leads48h_subject' => 'Tu cupón de :percent vale solo 48 horas: :code',
        'leads48h_preheader' => 'Úsalo antes de que venza: :code te da :percent en tu compra.',
        'leads48h_title' => '¡:percent de descuento por 48 horas!',
        'leads48h_text' => 'Te dejamos un cupón exclusivo para que te equipes con cascos, guantes, botas y chaquetas para moto. Es válido solo por 48 horas y para un uso.',
        'leads48h_button' => 'Usar mi cupón',
        'leads31dic_subject' => 'Tu cupón de :percent ahora vale hasta el 31 de diciembre: :code',
        'leads31dic_preheader' => 'Te alargamos el descuento: :code te da :percent hasta el 31-dic.',
        'leads31dic_title' => '¡Tu :percent de descuento vale hasta el 31 de diciembre!',
        'leads31dic_text' => 'Te alargamos tu cupón exclusivo para que cierres el año equipado: cascos, guantes, botas y chaquetas para moto. Es para un uso y vale hasta el 31 de diciembre a las 23:59 (hora de Bolivia). Si dudas con la talla o el envío, respóndenos este correo o escríbenos por WhatsApp.',
        'leads31dic_button' => 'Usar mi cupón',
        'coupon_label' => 'Tu cupón',
        'coupon_off' => ':percent de descuento',
        'expires' => 'Válido hasta el :date (hora de Bolivia)',
        'hint' => 'El botón guarda el cupón en tu carrito. También puedes copiar el código y pegarlo en el pago.',
        'benefit_shipping' => 'Envío estándar gratis, excepto Sudamérica',
        'benefit_size' => 'Asesoría de talla por WhatsApp',
        'benefit_secure' => 'Pago seguro con tarjeta o PayPal',
    ],
];
