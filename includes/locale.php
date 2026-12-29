<?php
$locale = isset($locale) ? $locale : "es";
$locale = in_array($locale, ["es", "en"], true) ? $locale : "es";

$translations = [
    "es" => [
        "site_title" => "Movent | Movimiento, fuerza y atención",
        "site_description" =>
            "Movent es un espacio para recuperar energía, fuerza y atención a través de movimiento, movilidad y conciencia corporal en Dénia.",
        "meta_description" =>
            "Espacio para recuperar energía, fuerza y presencia a través de movimiento consciente y entrenamiento funcional.",
        "nav_home" => "Inicio",
        "nav_proposal" => "La Propuesta",
        "nav_benefits" => "Beneficios",
        "nav_classes" => "Clases",
        "nav_values" => "Valores",
        "values_title" => "Nuestros valores",
        "value_1_title" => "Práctica",
        "value_1_text" =>
            "La capacidad y el aprendizaje se construyen con la repetición. No buscamos acumular ejercicios, sino una práctica significativa para progresar con el tiempo.",
        "value_2_title" => "Feedback",
        "value_2_text" =>
            "Escuchar, observar y ajustar. La práctica semanal te permite obtener un feedback constante sobre tu proceso de cambio en tus capacidades físicas.",
        "value_3_title" => "Capacidad vital",
        "value_3_text" =>
            "Aumentar tu energía para afrontar las demandas de la vida. Disponer de más vitalidad para responder, adaptarte y recuperarte.",
        "value_4_title" => "Autonomía",
        "value_4_text" =>
            "Aprender a moverte y descubrir cómo entrenar de manera efectiva dentro y fuera de Movent.",
        "nav_longevity" => "Longevidad",
        "nav_events" => "Eventos",
        "nav_contact" => "Contacto",
        "blog_view_all" => "Ver todos los artículos",
        "blog_empty" => "Todavía no hay artículos.",
        "newsletter_title" => "Newsletter",
        "newsletter_intro" =>
            "Recibe novedades, ideas y contenidos de Movent en tu correo.",
        "newsletter_email" => "Tu correo electrónico",
        "newsletter_consent" =>
            "Acepto recibir la newsletter de Movent por correo electrónico.",
        "newsletter_submit" => "Apuntarme",
        "newsletter_success" =>
            "Gracias. Hemos recibido tu solicitud de suscripción.",
        "newsletter_invalid_email" => "Introduce un correo electrónico válido.",
        "newsletter_consent_required" => "Debes aceptar recibir la newsletter.",
        "newsletter_error" =>
            "No se ha podido guardar tu suscripción. Inténtalo de nuevo.",
        "newsletter_js_required" =>
            "Para suscribirte, activa JavaScript y recarga la página.",
        "nav_open" => "Abrir menú",
        "nav_close" => "Cerrar menú",
        "nav_label" => "Navegación principal",
        "nav_working_method" => "Forma de trabajar",
        "nav_audience" => "Para quién",
        "nav_philosophy" => "Filosofía",
        "nav_about" => "Quiénes Somos",
        "nav_lang" => "English",
        "whatsapp_link" => "Contactar por WhatsApp",
        "eyebrow_location" => "Movent • Dénia",
        "hero_title" =>
            "Movimiento, fuerza y atención para vivir con más energía.",
        "hero_title_parts" => [
            "Movimiento",
            ", fuerza",
            " y atención",
            " para vivir con más energía.",
        ],
        "hero_copy" =>
            "Movent es un espacio para personas que sienten que la vida moderna exige demasiado y ofrece pocas herramientas para sostenerlo.",
        "hero_strap" => "Entrena para tener más recursos.",
        "hero_strap_1" => "Muévete para saber utilizarlos.",
        "hero_strap_2" => "Aprende a sentir tu cuerpo para responder mejor.",
        "hero_cta_primary" => "Reservar clase de prueba",
        "hero_cta_secondary" => "Ver clases",
        "highlight_one_title" => "Fuerza útil",
        "highlight_one_text" =>
            "Entrenamientos que mejoran tu cuerpo y tu forma de vivir.",
        "highlight_two_title" => "Movimiento consciente",
        "highlight_two_text" => "Más claridad, más movilidad y menos tensión.",
        "vital_capacity_copy" => "Filosofía",
        "vital_capacity_title" => "¿Qué es la capacidad vital?",
        "vital_capacity_home_title" => "Capacidad para vivir",
        "vital_capacity_home_text_1" =>
            "Entrenamos para que tengas más recursos para afrontar la vida, hoy y dentro de muchos años.",
        "vital_capacity_home_text_2" =>
            "El movimiento, la atención y la fuerza forman parte de una misma práctica: desarrollar tu capacidad, recuperarte mejor y conservar tu autonomía con el paso del tiempo.",
        "vital_capacity_home_text_3" =>
            "No se trata de hacer cada vez más. Se trata de que la vida te cueste cada vez menos.",
        "vital_capacity_home_cta" => "Descubre nuestra filosofía",
        "vital_capacity_philosophy_title" => "capacidad vital",
        "vital_capacity_philosophy_title_1" => "respiración",
        "vital_capacity_philosophy_title_2" => "longevidad",
        "vital_capacity_intro" =>
            "Es el margen que tiene tu organismo para responder a las demandas de la vida, recuperarse y seguir funcionando bien.",
        "vital_capacity_demands" =>
            "<span>Entrenar</span><span>Trabajar.</span><span>Pensar con claridad.</span><span>Cuidar.</span><span>Jugar.</span><span>Moverte.</span><span>Afrontar momentos difíciles.</span><span>Descansar y volver a estar preparado.</span>",
        "vital_capacity_text_1" =>
            "No queremos simplemente añadir otra demanda a tu semana. Queremos que el entrenamiento aumente los recursos con los que afrontas todo lo demás.",
        "vital_capacity_text_2" =>
            "No se trata de hacer cada vez más. Se trata de que la vida te cueste cada vez menos.",
        "proposal_eyebrow" => "Los 3 elementos",
        "proposal_intro" => "Nuestra forma de trabajar parte de tres pilares.",
        "proposal_card_1_title" => "Fuerza",
        "proposal_card_1_lead" => "Construye recursos.",
        "proposal_card_1_text_1" =>
            "La fuerza es una de las capacidades fundamentales para mantener nuestra autonomía a lo largo de la vida.",
        "proposal_card_1_text_2" =>
            "Entrenamos para desarrollar músculo, ser más capaz y construir un cuerpo más resistente.",
        "proposal_card_1_text_3" =>
            "Pero no ganamos fuerza únicamente para levantar más peso.",
        "proposal_card_1_text_4" =>
            "Creamos fuerza que puedas utilizar con más control.",
        "proposal_card_2_title" => "Movimiento",
        "proposal_card_2_lead" => "Amplía tus posibilidades.",
        "proposal_card_2_text_1" => "Un cuerpo capaz no solo necesita fuerza.",
        "proposal_card_2_text_2" =>
            "Necesita movilidad, coordinación, equilibrio y diferentes maneras de resolver una misma situación.",
        "proposal_card_2_text_3" =>
            "Exploramos el movimiento para conservar y ampliar las posibilidades del cuerpo.",
        "proposal_card_2_text_4" =>
            "Porque envejecer bien no consiste únicamente en mantener músculo.",
        "proposal_card_2_text_5" =>
            "También consiste en seguir teniendo capacidad de movimiento en diferentes contextos.",
        "proposal_card_3_title" => "Atención",
        "proposal_card_3_lead" => "Aprende a percibir para responder mejor.",
        "proposal_card_3_text_1" => "La atención conecta todo lo anterior.",
        "proposal_card_3_text_2" =>
            'Percibir tu respiración\nTu tensión\nTu posición\nTu equilibrio\nTu esfuerzo\nTu fatiga\nTu entorno',
        "proposal_card_3_text_3" =>
            "Cuanta más información eres capaz de percibir, más precisa puede ser tu respuesta.",
        "benefits_eyebrow" => "Beneficios",
        "benefits_title" => "Mejorar la energía desde la raíz.",
        "benefits_prefix" => "Con el tiempo notarás",
        "benefits_current" => "más energía durante el día",
        "classes_eyebrow" => "Nuestras clases",
        "classes_title" =>
            "Entrenamientos pensados para construir fuerza y conciencia.",
        "class_strength_tags" => ["Fuerza", "Estabilidad", "Potencia"],
        "class_move_tags" => ["Movilidad", "Control", "Coordinación"],
        "class_handstand_tags" => ["Equilibrio", "Fuerza", "Atención"],
        "classes_selector_title" => "Elige tu clase",
        "read_more" => "Leer más",
        "read_less" => "Leer menos",
        "class_strength_title" => "Strength",
        "class_strength_lead" => "Construir un cuerpo fuerte y útil.",
        "class_strength_text_1" =>
            "Fuerza, masa muscular, estabilidad, movimientos unilaterales, cargas externas, peso corporal y potencia.",
        "class_strength_text_2" =>
            "Una práctica medible y ajustada al nivel de cada persona.",
        "class_move_title" => "The Move",
        "class_move_lead" => "Moverte mejor significa tener más posibilidades.",
        "class_move_text_1" =>
            "Movilidad, coordinación, desplazamientos en el suelo, equilibrio, control corporal y exploración del movimiento.",
        "class_move_text_2" => "No buscamos simplemente ser más flexibles.",
        "class_move_text_3" =>
            "Practicamos para disponer de un cuerpo capaz de encontrar soluciones ante cualquier contexto cotidiano o deportivo.",
        "class_handstand_title" => "Handstand",
        "class_handstand_lead" => "Fuerza. Control. Atención.",
        "class_handstand_text_1" =>
            "El equilibrio sobre las manos es mucho más que conseguir una posición.",
        "class_handstand_text_2" =>
            "Es una práctica donde confluyen movilidad, fuerza, conciencia corporal, equilibrio, consistencia y atención.",
        "class_handstand_text_3" =>
            "No necesitas saber hacer el pino para empezar, necesitas compromiso con esta práctica a largo plazo.",
        "breathing_title" => "La respiración forma parte del entrenamiento",
        "breathing_intro" =>
            "No entendemos la respiración como algo separado del movimiento.",
        "breathing_text_1" => "Está presente en todas nuestras prácticas.",
        "breathing_text_2" =>
            "La utilizamos para observar cómo llegas, mejorar determinadas posiciones, gestionar el esfuerzo, recuperar entre estímulos y facilitar la transición después del entrenamiento.",
        "breathing_text_3" =>
            "Con el tiempo empiezas a reconocer algo importante: tu respiración también te informa de cómo estás respondiendo.",
        "breathing_text_4" =>
            "Y lo que aprendes entrenando puede acompañarte fuera del estudio Movent.",
        "intake_title" => "Antes de empezar, queremos conocerte",
        "intake_intro" => "Cada persona llega con una historia diferente.",
        "intake_context_label" => "Aspectos de tu contexto",
        "intake_context_items" => [
            "Trabajo",
            "Familia",
            "Sueño",
            "Estrés",
            "Experiencias anteriores",
            "Lesiones",
            "Expectativas",
            "Energía disponible",
        ],
        "intake_text_1" =>
            "Por eso el proceso no empieza preguntando únicamente:",
        "intake_question_1" => "¿Qué quieres conseguir?",
        "intake_text_2" => "También queremos saber:",
        "intake_question_2" => "¿Cómo es tu vida ahora?",
        "intake_text_3" =>
            "La entrevista inicial nos permite entender tu contexto y buscar aquellas intervenciones que puedan producir un mayor cambio.",
        "intake_text_4" => "A veces necesitas entrenar más.",
        "intake_text_5" => "Otras veces necesitas entrenar diferente.",
        "intake_text_6" =>
            "Y en ocasiones el mayor cambio ocurre fuera del entrenamiento.",
        "response_title" => "Observamos cómo respondes",
        "response_intro" =>
            "Progresar no significa únicamente levantar más peso o realizar movimientos más difíciles.",
        "response_text_1" => "También observamos:",
        "response_label" => "Señales que tenemos en cuenta",
        "response_items" => [
            "Energía",
            "Recuperación",
            "Sueño",
            "Carga diaria",
            "Percepción del esfuerzo",
        ],
        "response_text_2" =>
            "Porque un programa puede estar funcionando sobre el papel mientras la persona cada vez tiene menos energía.",
        "response_text_3" =>
            "La pregunta que repetimos durante el proceso es sencilla:",
        "response_question" => "¿Cómo estás respondiendo?",
        "response_text_4" => "A partir de ahí podemos ajustar.",
        "attention_title" => "Atención real",
        "attention_intro" =>
            "Nos movemos en grupos reducidos para poder crear un ambiente favorable de práctica e interacción en momentos puntuales.",
        "attention_label" => "Todo importa",
        "attention_items" => [
            "Tu experiencia",
            "Tu movilidad",
            "Tu fuerza",
            "Tu recuperación",
            "Tu momento vital",
        ],
        "attention_text_1" =>
            "El entrenador puede observar, modificar cargas, adaptar movimientos y ayudarte a encontrar el estímulo adecuado para ti.",
        "attention_text_2" =>
            "Cada persona necesita una dosis adecuada. Cada persona conecta con su cuerpo en una experiencia compartida.",
        "events_title" => "Eventos",
        "events_intro" =>
            "La salud no termina cuando acaba el entrenamiento.",
        "events_description" =>
            "Por eso Movent también es un espacio para aprender.",
        "events_label" =>
            "A través de talleres, encuentros y profesionales colaboradores profundizamos en temas de bienestar y salud.",
        "events_image_alt" => "Encuentro de movimiento y salud en Movent",
        "events_items" => [
            "Manejo del estrés",
            "Sueño y recuperación",
            "Fuerza y longevidad",
            "Salud metabólica",
            "Mujer +40 y menopausia",
            "Movilidad y salud articular",
            "Longevidad",
            "Hábitos y ritmos diarios",
        ],
        "longevity_title" => "Longevidad",
        "longevity_intro" =>
            "Para nosotros longevidad no significa simplemente vivir más años. Significa conservar capacidad durante esos años.",
        "longevity_label" => "Capacidad para seguir haciendo",
        "longevity_items" => [
            "Levantarte del suelo",
            "Cargar peso",
            "Caminar durante horas",
            "Jugar con tus hijos o nietos",
            "Aprender movimientos nuevos",
            "Mantener equilibrio",
            "Seguir siendo autónomo",
        ],
        "longevity_text_1" =>
            "Y, sobre todo, disponer de suficiente energía para seguir participando en tu propia vida.",
        "longevity_text_2" =>
            "Por eso no entrenamos pensando únicamente en el cuerpo que tienes hoy. Nos movemos pensando también en el cuerpo que quieres seguir teniendo dentro de 10, 20 o 30 años.",
        "longevity_image_alt" =>
            "Persona caminando por un paisaje cubierto de niebla",
        "audience_eyebrow" => "Para quién es",
        "audience_title" =>
            "Este espacio está pensado para ti si buscas moverte mejor y sentirte mejor.",
        "audience_item_1" => "Quieres mejorar tu movilidad y reducir dolores.",
        "audience_item_2" => "Sientes falta de energía o fatiga acumulada.",
        "audience_item_3" =>
            "Buscas un entrenamiento más inteligente y respetuoso con tu cuerpo.",
        "audience_item_4" =>
            "Necesitas volver a escucharte y recuperar presencia.",
        "philosophy_eyebrow" => "Filosofía",
        "philosophy_title" =>
            "La salud no es una lucha constante. Es crear las condiciones adecuadas.",
        "philosophy_text" =>
            "Respirar mejor, moverse mejor, descansar mejor y respetar ritmos. La energía aparece cuando el cuerpo encuentra orden.",
        "quote_text" =>
            "No necesitas hacerlo mejor. Necesitas interferir menos.",
        "cta_title" => "Volver a lo esencial.",
        "cta_text" =>
            "Una forma de vivir con más claridad en un mundo lleno de ruido y más coherencia con tu biología.",
        "cta_button" => "Reservar clase de prueba",
        "about_title" => "Quiénes Somos",
        "about_intro" =>
            "Somos una empresa dedicada a la excelencia, con más de 10 años de experiencia en el sector.",
        "about_text" =>
            "Nuestra misión es ayudar a nuestros clientes a alcanzar sus objetivos mediante el uso de tecnología de vanguardia y un equipo humano altamente cualificado.",
        "footer_title" => "Movent",
        "footer_tagline" => "Move. Strong. Aware.",
        "footer_place" => "Dénia",
        "footer_reservas" => "Reservas",
        "lang_switch_href" => "/en/",
        "booking_title" => "Reservar clase de prueba",
        "booking_side_text" =>
            "Texto de ejemplo. Cuéntanos qué te gustaría trabajar y te proponemos la mejor opción para empezar.",
        "booking_class" => "Clase",
        "booking_classes" => [
            "fuerza" => "Fuerza",
            "movilidad" => "Movilidad",
            "handstand" => "Handstand",
            "no_se" => "No lo sé",
        ],
        "booking_level" => "Tu nivel",
        "booking_levels" => [
            "cero" => "Empiezo desde cero",
            "antes" => "He entrenado antes",
            "menudo" => "Entreno a menudo",
        ],
        "booking_day" => "Día que te va bien",
        "booking_open_days" => "Abrimos lunes, martes, miércoles y viernes.",
        "booking_weekdays" => [
            1 => "lun",
            2 => "mar",
            3 => "mié",
            4 => "jue",
            5 => "vie",
            6 => "sáb",
            7 => "dom",
        ],
        "booking_months" => [
            1 => "enero",
            2 => "febrero",
            3 => "marzo",
            4 => "abril",
            5 => "mayo",
            6 => "junio",
            7 => "julio",
            8 => "agosto",
            9 => "septiembre",
            10 => "octubre",
            11 => "noviembre",
            12 => "diciembre",
        ],
        "booking_slot" => "Franja",
        "booking_slots" => [
            "manana" => ["Mañana", "apertura - 13:00"],
            "mediodia" => ["Mediodía", "13:00 - 16:00"],
            "tarde" => ["Tarde", "16:00 - 19:00"],
        ],
        "booking_name" => "Tu nombre",
        "booking_email" => "Tu email",
        "booking_submit" => "Enviar",
        "booking_sending" => "Enviando...",
        "booking_ok" =>
            "Gracias. Hemos recibido tu solicitud y te responderemos pronto.",
        "booking_err_email" => "Introduce un email válido.",
        "booking_err_send" =>
            "No se ha podido enviar el mensaje. Inténtalo de nuevo.",
        "booking_err_save" => "No se ha podido guardar la solicitud.",
    ],
    "en" => [
        "site_title" => "Movent | Movent, strength and awareness",
        "site_description" =>
            "Movent is a space to recover energy, strength and attention through movement, mobility and body awareness in Dénia.",
        "meta_description" =>
            "A space to recover energy, strength and presence through mindful movement and functional training.",
        "nav_home" => "Home",
        "nav_proposal" => "The Proposal",
        "nav_benefits" => "Benefits",
        "nav_classes" => "Classes",
        "nav_values" => "Values",
        "values_title" => "Our values",
        "value_1_title" => "Practice",
        "value_1_text" =>
            "Ability and learning are built through repetition. We are not looking to accumulate exercises, but to develop a meaningful practice that helps you progress over time.",
        "value_2_title" => "Feedback",
        "value_2_text" =>
            "Listen, observe and adjust. Weekly practice gives you ongoing feedback on how your physical abilities are changing.",
        "value_3_title" => "Vital capacity",
        "value_3_text" =>
            "Build the energy to meet life's demands. Have more vitality to respond, adapt and recover.",
        "value_4_title" => "Autonomy",
        "value_4_text" =>
            "Learn to move and discover how to train effectively, both inside and outside Movent.",
        "nav_longevity" => "Longevity",
        "nav_events" => "Events",
        "nav_contact" => "Contact",
        "blog_view_all" => "View all articles",
        "blog_empty" => "There are no articles yet.",
        "newsletter_title" => "Newsletter",
        "newsletter_intro" =>
            "Get updates, ideas and content from Movent in your inbox.",
        "newsletter_email" => "Your email address",
        "newsletter_consent" =>
            "I agree to receive the Movent newsletter by email.",
        "newsletter_submit" => "Subscribe",
        "newsletter_success" =>
            "Thank you. We have received your subscription request.",
        "newsletter_invalid_email" => "Please enter a valid email address.",
        "newsletter_consent_required" =>
            "You must agree to receive the newsletter.",
        "newsletter_error" =>
            "We could not save your subscription. Please try again.",
        "newsletter_js_required" =>
            "To subscribe, enable JavaScript and reload the page.",
        "nav_open" => "Open menu",
        "nav_close" => "Close menu",
        "nav_label" => "Main navigation",
        "nav_working_method" => "Working Method",
        "nav_audience" => "For whom",
        "nav_philosophy" => "Philosophy",
        "nav_about" => "About",
        "nav_lang" => "Español",
        "whatsapp_link" => "Contact us on WhatsApp",
        "eyebrow_location" => "Movent • Dénia",
        "hero_title" =>
            "Movement, strength and awareness to live with more energy.",
        "hero_title_parts" => [
            "Movement",
            ", strength",
            " and awareness",
            " to live with more energy.",
        ],
        "hero_copy" =>
            "Movent is a space for people who feel modern life demands too much and offers too few tools to sustain it.",
        "hero_strap" => "Recover energy, clarity and balance.",
        "hero_strap_1" => "Move to learn how to use those resources.",
        "hero_strap_2" =>
            "Learn to listen to your body so you can respond better.",
        "vital_capacity_philosophy_title" => "vital capacity",
        "vital_capacity_philosophy_title_1" => "breathing",
        "vital_capacity_philosophy_title_2" => "longevity",
        "hero_cta_primary" => "Book a trial class",
        "hero_cta_secondary" => "See classes",
        "highlight_one_title" => "Useful strength",
        "highlight_one_text" =>
            "Trainings that improve your body and your way of living.",
        "highlight_two_title" => "Mindful movement",
        "highlight_two_text" => "More clarity, more mobility and less tension.",
        "vital_capacity_title" => "What is vital capacity?",
        "vital_capacity_copy" => "Vital capacity",
        "vital_capacity_intro" =>
            'It is the margin your body has to respond to life\'s demands, recover and continue functioning well.',
        "vital_capacity_demands" =>
            "<span>Train.</span><span>Work.</span><span>Think clearly.</span><span>Care.</span><span>Play.</span><span>Move.</span><span>Face difficult moments.</span><span>Rest and be ready again.</span>",
        "vital_capacity_text_1" =>
            "We do not simply want to add another demand to your week. We want training to increase the resources you use to face everything else.",
        "vital_capacity_text_2" =>
            "It is not about doing more and more. It is about life costing you less and less.",
        "proposal_eyebrow" => "The proposal",
        "proposal_intro" => "The way we work is built on three pillars.",
        "proposal_card_1_title" => "Strength",
        "proposal_card_1_lead" => "Build resources.",
        "proposal_card_1_text_1" =>
            "Strength is one of the fundamental capacities for keeping your autonomy throughout life.",
        "proposal_card_1_text_2" =>
            "We train to build muscle, become more capable and build a more resilient body.",
        "proposal_card_1_text_3" =>
            "But we do not build strength just to lift more weight.",
        "proposal_card_1_text_4" =>
            "We build strength you can use with more control.",
        "proposal_card_2_title" => "Movement",
        "proposal_card_2_lead" => "Expand your possibilities.",
        "proposal_card_2_text_1" =>
            "A capable body does not only need strength.",
        "proposal_card_2_text_2" =>
            "It needs mobility, coordination, balance and different ways of solving the same situation.",
        "proposal_card_2_text_3" =>
            'We explore movement to preserve and expand the body\'s possibilities.',
        "proposal_card_2_text_4" =>
            "Because aging well is not only about keeping muscle.",
        "proposal_card_2_text_5" =>
            "It is also about keeping the capacity to move in different contexts.",
        "proposal_card_3_title" => "Attention",
        "proposal_card_3_lead" =>
            "Learn to perceive in order to respond better.",
        "proposal_card_3_text_1" => "Attention connects everything above.",
        "proposal_card_3_text_2" =>
            'Perceiving your breathing.\nYour tension.\nYour position.\nYour balance.\nYour effort.\nYour fatigue.\nYour surroundings.',
        "proposal_card_3_text_3" =>
            "The more information you are able to perceive, the more precise your response can be.",
        "benefits_eyebrow" => "Benefits",
        "benefits_title" => "Improve energy from the root.",
        "benefits_prefix" => "Over time you will notice",
        "benefits_current" => "more energy throughout the day",
        "classes_eyebrow" => "Our classes",
        "classes_title" =>
            "Trainings designed to build strength and awareness.",
        "class_strength_tags" => ["Strength", "Stability", "Power"],
        "class_move_tags" => ["Mobility", "Control", "Coordination"],
        "class_handstand_tags" => ["Balance", "Strength", "Attention"],
        "classes_selector_title" => "Choose your class",
        "read_more" => "Read more",
        "read_less" => "Read less",
        "class_strength_title" => "Strength",
        "class_strength_lead" => "Build a strong and useful body.",
        "class_strength_text_1" =>
            "Strength, muscle mass, stability, unilateral movements, external loads, body weight and power.",
        "class_strength_text_2" =>
            'A measurable practice tailored to each person\'s level.',
        "class_move_title" => "The Move",
        "class_move_lead" => "Moving better means having more possibilities.",
        "class_move_text_1" =>
            "Mobility, coordination, ground locomotion, balance, body control and movement exploration.",
        "class_move_text_2" => "We do not seek to be more flexible only.",
        "class_move_text_3" =>
            "We practise to develop a body capable of finding solutions in any everyday or sporting context.",
        "class_handstand_title" => "Handstand",
        "class_handstand_lead" => "Strength. Control. Attention.",
        "class_handstand_text_1" =>
            "Balancing on your hands is far more than achieving a position.",
        "class_handstand_text_2" =>
            "It is a practice where mobility, strength, body awareness, balance, consistency and attention come together.",
        "class_handstand_text_3" =>
            "You do not need to know how to handstand to begin; you need commitment to this long-term practice.",
        "breathing_title" => "Breathing is part of training",
        "breathing_intro" =>
            "We do not understand breathing as something separate from movement.",
        "breathing_text_1" => "It is present in all our practices.",
        "breathing_text_2" =>
            "We use it to observe how you arrive, improve certain positions, manage effort, recover between stimuli and ease the transition after training.",
        "breathing_text_3" =>
            "Over time, you begin to recognise something important: your breathing also tells you how you are responding.",
        "breathing_text_4" =>
            "And what you learn in training can accompany you outside the Movent studio.",
        "intake_title" => "Before starting, we want to know you",
        "intake_intro" => "Each person arrives with a different history.",
        "intake_context_label" => "Parts of your context",
        "intake_context_items" => [
            "Work",
            "Family",
            "Sleep",
            "Stress",
            "Previous experiences",
            "Injuries",
            "Expectations",
            "Available energy",
        ],
        "intake_text_1" =>
            "That is why the process does not begin by asking only:",
        "intake_question_1" => "What do you want to achieve?",
        "intake_text_2" => "We also want to know:",
        "intake_question_2" => "What is your life like now?",
        "intake_text_3" =>
            "The initial interview helps us understand your context and look for the interventions that can create the greatest change.",
        "intake_text_4" => "Sometimes you need to train more.",
        "intake_text_5" => "Other times you need to train differently.",
        "intake_text_6" =>
            "And sometimes the greatest change happens outside training.",
        "response_title" => "We observe how you respond",
        "response_intro" =>
            "Progress does not only mean lifting more weight or performing more difficult movements.",
        "response_text_1" => "We also observe:",
        "response_label" => "Signals we take into account",
        "response_items" => [
            "Energy",
            "Recovery",
            "Sleep",
            "Daily load",
            "Perceived effort",
        ],
        "response_text_2" =>
            "A program can be working on paper while the person has less and less energy.",
        "response_text_3" =>
            "The question we repeat throughout the process is simple:",
        "response_question" => "How are you responding?",
        "response_text_4" => "From there, we can adjust.",
        "attention_title" => "Real attention",
        "attention_intro" =>
            "We work in small groups to create a favourable environment for practice and occasional interaction.",
        "attention_label" => "Everything matters",
        "attention_items" => [
            "Your experience",
            "Your mobility",
            "Your strength",
            "Your recovery",
            "Your current stage of life",
        ],
        "attention_text_1" =>
            "The coach can observe, modify loads, adapt movements and help you find the right stimulus for you.",
        "attention_text_2" =>
            "Each person needs the right dose. Each person connects with their body in a shared experience.",
        "events_title" => "Events",
        "events_intro" =>
            "Health does not end when training does.",
        "events_description" =>
            "That is why Movent is also a place to learn.",
        "events_label" =>
            "Through workshops, gatherings and collaborating professionals, we explore topics related to wellbeing and health.",
        "events_image_alt" => "Movement and health gathering at Movent",
        "events_items" => [
            "Stress management",
            "Sleep and recovery",
            "Strength and longevity",
            "Metabolic health",
            "Women 40+ and menopause",
            "Mobility and joint health",
            "Longevity",
            "Daily habits and rhythms",
        ],
        "longevity_title" => "Longevity",
        "longevity_intro" =>
            "For us, longevity does not simply mean living more years. It means maintaining capacity throughout those years.",
        "longevity_label" => "Capacity to keep doing",
        "longevity_items" => [
            "Getting up from the floor",
            "Carrying weight",
            "Walking for hours",
            "Playing with your children or grandchildren",
            "Learning new movements",
            "Keeping balance",
            "Remaining independent",
        ],
        "longevity_text_1" =>
            "And, above all, having enough energy to keep participating in your own life.",
        "longevity_text_2" =>
            "That is why we do not train only for the body you have today. We also move for the body you want to keep in 10, 20 or 30 years.",
        "longevity_image_alt" => "A person walking through a foggy landscape",
        "audience_eyebrow" => "Who it is for",
        "audience_title" =>
            "This space is designed for you if you want to move better and feel better.",
        "audience_item_1" =>
            "You want to improve your mobility and reduce pain.",
        "audience_item_2" => "You feel lack of energy or accumulated fatigue.",
        "audience_item_3" =>
            "You seek smarter training that respects your body.",
        "audience_item_4" =>
            "You need to listen to yourself again and recover presence.",
        "philosophy_eyebrow" => "Philosophy",
        "philosophy_title" =>
            "Health is not a constant struggle. It is creating the right conditions.",
        "philosophy_text" =>
            "Breathe better, move better, rest better and respect rhythms. Energy appears when the body finds order.",
        "quote_text" =>
            "You do not need to do it better. You need to interfere less.",
        "cta_title" => "Return to the essential.",
        "cta_text" =>
            "A way of living with more clarity in a noisy world and more coherence with your biology.",
        "cta_button" => "Book a trial class",
        "about_title" => "About",
        "about_intro" =>
            "We are a company dedicated to excellence, with over 10 years of experience in the sector.",
        "about_text" =>
            "Our mission is to help our clients reach their goals through cutting-edge technology and a highly qualified human team.",
        "footer_title" => "Movent",
        "footer_tagline" => "Move. Strong. Aware.",
        "footer_place" => "Dénia",
        "footer_reservas" => "Bookings",
        "lang_switch_href" => "/",
        "booking_title" => "Book a trial class",
        "booking_side_text" =>
            "Sample text. Tell us what you would like to work on and we will suggest the best way to start.",
        "booking_class" => "Class",
        "booking_classes" => [
            "fuerza" => "Strength",
            "movilidad" => "Mobility",
            "handstand" => "Handstand",
            "no_se" => "I don't know",
        ],
        "booking_level" => "Your level",
        "booking_levels" => [
            "cero" => "Starting from zero",
            "antes" => "I have trained before",
            "menudo" => "I train often",
        ],
        "booking_day" => "Day that suits you",
        "booking_open_days" =>
            "We are open on Mondays, Tuesdays, Wednesdays and Fridays.",
        "booking_weekdays" => [
            1 => "Mon",
            2 => "Tue",
            3 => "Wed",
            4 => "Thu",
            5 => "Fri",
            6 => "Sat",
            7 => "Sun",
        ],
        "booking_months" => [
            1 => "January",
            2 => "February",
            3 => "March",
            4 => "April",
            5 => "May",
            6 => "June",
            7 => "July",
            8 => "August",
            9 => "September",
            10 => "October",
            11 => "November",
            12 => "December",
        ],
        "booking_slot" => "Time slot",
        "booking_slots" => [
            "manana" => ["Morning", "opening - 13:00"],
            "mediodia" => ["Midday", "13:00 - 16:00"],
            "tarde" => ["Afternoon", "16:00 - 19:00"],
        ],
        "booking_name" => "Your name",
        "booking_email" => "Your email",
        "booking_submit" => "Send",
        "booking_sending" => "Sending...",
        "booking_ok" =>
            "Thank you. We have received your request and will reply soon.",
        "booking_err_email" => "Please enter a valid email.",
        "booking_err_send" =>
            "The message could not be sent. Please try again.",
        "booking_err_save" => "The request could not be saved.",
    ],
];

$t = $translations[$locale] ?? $translations["es"];

$home_url = $locale === "en" ? "/en/" : "/";
$about_url = $locale === "en" ? "/en/quienes-somos.php" : "/quienes-somos.php";
$lang_switch_url = $t["lang_switch_href"];
$canonical_url =
    $locale === "en" ? "https://www.movent.com/en/" : "https://www.movent.com/";