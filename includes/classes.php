 <?php $classes = [
     [
         "key" => "strength",
         "images" => [
             ["img" => "imagen_1092x600.webp", "alt" => "Anillas"],
             //  ["img" => "111.webp", "alt" => "Mujer levantando una mancuerna"],
             //  [
             //      "img" => "1111.webp",
             //      "alt" => "Alumnos entrenando con mancuernas",
             //  ],
             //  [
             //      "img" => "111111.webp",
             //      "alt" => "Mujer levantando una mancuerna",
             //  ],
             //  [
             //      "img" => "DSC05257.webp",
             //      "alt" => "Entrenamiento con kettlebell",
             //  ],
             //  [
             //      "img" => "DSC05260.webp",
             //      "alt" => "Clase de fuerza con kettlebell",
             //  ],
             //  [
             //      "img" => "DSC055733.webp",
             //      "alt" => "Entrenamiento funcional en grupo",
             //  ],
             //  ["img" => "DSC05606 2.webp", "alt" => "Entrenamiento funcional"],
             //  [
             //      "img" => "DSC05619.webp",
             //      "alt" => "Mujer entrenando con kettlebell",
             //  ],
             //  [
             //      "img" => "DSC05625.webp",
             //      "alt" => "Mujer realizando un ejercicio con kettlebell",
             //  ],
         ],
         "texts" => 2,
         "duration" => 60,
     ],
     [
         "key" => "move",
         "images" => [
             [
                 "img" => "11.webp",
                 "alt" => "Practica de movilidad con kettlebell",
             ],
             [
                 "img" => "1673868591646.webp",
                 "alt" => "Grupo realizando ejercicios de movilidad",
             ],
             [
                 "img" => "DSC05238 2.webp",
                 "alt" => "Grupo practicando movimiento en el suelo",
             ],
             [
                 "img" => "DSC05268.webp",
                 "alt" => "Practica de movilidad en el suelo",
             ],
             [
                 "img" => "DSC05560.webp",
                 "alt" => "Ejercicio de movilidad de hombros",
             ],
             [
                 "img" => "DSC05595.webp",
                 "alt" => "Alumnas entrenando con anillas",
             ],
             [
                 "img" => "DSC05602.webp",
                 "alt" => "Practica de movimiento con anillas",
             ],
             [
                 "img" => "DSC05636 2.webp",
                 "alt" => "Ejercicio de movilidad en el suelo",
             ],
             [
                 "img" => "DSC05641 2.webp",
                 "alt" => "Alumna practicando un ejercicio de movilidad",
             ],
         ],
         "texts" => 3,
         "duration" => 90,
     ],
     [
         "key" => "handstand",
         "images" => [
             [
                 "img" => "11111.webp",
                 "alt" => "Alumno practicando un movimiento de fuerza",
             ],
             [
                 "img" => "18FCB0E7-9DA2-4D36-876C-8ACE0D09F29B.webp",
                 "alt" => "Alumno practicando un ejercicio en el suelo",
             ],
             [
                 "img" => "2CCF33D7-C147-4F74-8F77-3808B24F5F64.webp",
                 "alt" => "Alumno practicando fuerza corporal",
             ],
             [
                 "img" => "511FC834-A9E8-4DB4-AD8C-EE6E002A3BDA.webp",
                 "alt" => "Practica de fuerza y control corporal",
             ],
             [
                 "img" => "DSC05250 2.webp",
                 "alt" => "Mujer levantando una mancuerna",
             ],
             [
                 "img" => "DSC05264 2.webp",
                 "alt" => "Alumno entrenando con anillas",
             ],
             [
                 "img" => "DSC05451 2.webp",
                 "alt" => "Alumnas practicando ejercicios con anillas",
             ],
             [
                 "img" => "DSC05620 2.webp",
                 "alt" => "Alumno entrenando con anillas",
             ],
             [
                 "img" => "EB993017-8059-467C-BDB1-CD0100FFD5992.webp",
                 "alt" => "Practica de fuerza y equilibrio",
             ],
         ],
         "texts" => 3,
         "duration" => 75,
     ],
 ]; ?>
 <section id="clases" class="section">
     <div class="container">
         <div class="section-heading">
             <h2><?php echo $t["classes_eyebrow"]; ?></h2>
             <!-- <div class="separator"></div> -->
         </div>
         <div class="class-selector">
             <?php foreach ($classes as $i => $c): ?>
             <input type="radio" name="class" id="class-<?php echo $i; ?>" class="class-selector__radio"
                 <?php echo $i === 0 ? "checked" : ""; ?>>
             <?php endforeach; ?>

             <div class="class-stage">
                 <?php foreach ($classes as $i => $c): ?>
                 <section class="class-stage__carousel" data-i="<?php echo $i; ?>" role="group"
                     aria-roledescription="carrusel" aria-label="<?php echo $t[
                         "class_{$c["key"]}_title"
                     ]; ?>" aria-hidden="<?php echo $i === 0
    ? "false"
    : "true"; ?>">
                     <div class="class-stage__track" tabindex="0">
                         <?php foreach (
                             $c["images"]
                             as $imageIndex => $image
                         ): ?>
                         <figure class="class-stage__slide" role="group" aria-roledescription="diapositiva" aria-label="<?php echo $imageIndex +
                             1; ?> de <?php echo count(
     $c["images"],
 ); ?>" aria-hidden="<?php echo $imageIndex === 0 ? "false" : "true"; ?>">
                             <img loading="lazy" decoding="async" src="<?php echo $baseUrl; ?>/assets/images/WEB/INICIO/<?php echo $image[
    "img"
]; ?>" alt="<?php echo $image["alt"]; ?>">
                         </figure>
                         <?php endforeach; ?>
                     </div>
                     <div class="class-stage__caption">
                         <h3><?php echo $t["class_{$c["key"]}_title"]; ?></h3>
                         <p><?php echo $t["class_{$c["key"]}_lead"]; ?></p>
                     </div>
                     <div class="class-stage__controls">
                         <button class="class-stage__arrow class-stage__previous" type="button"
                             aria-label="Imagen anterior">
                             <span aria-hidden="true">&larr;</span>
                         </button>
                         <button class="class-stage__arrow class-stage__next" type="button"
                             aria-label="Imagen siguiente">
                             <span aria-hidden="true">&rarr;</span>
                         </button>
                     </div>
                 </section>
                 <?php endforeach; ?>
             </div>

             <div class="class-side">
                 <div class="class-tabs">
                     <p class="class-tabs__title"><?php echo $t[
                         "classes_selector_title"
                     ]; ?></p>
                     <?php foreach ($classes as $i => $c): ?>
                     <label for="class-<?php echo $i; ?>" class="class-tab" data-i="<?php echo $i; ?>">
                         <span class="class-tab__name"><?php echo $t[
                             "class_{$c["key"]}_title"
                         ]; ?></span>
                         <span class="class-tab__meta"><?php echo $c[
                             "duration"
                         ]; ?> min</span>
                     </label>
                     <?php endforeach; ?>
                 </div>

                 <div class="class-details">
                     <?php foreach ($classes as $i => $c): ?>
                     <div class="class-detail" data-i="<?php echo $i; ?>">
                         <div class="class-detail__copy">
                             <p><?php echo $t[
                                 "class_{$c["key"]}_text_1"
                             ]; ?></p>
                             <?php if ($c["texts"] > 1): ?>
                             <div class="class-more-mobile">
                                 <?php for ($n = 2; $n <= $c["texts"]; $n++): ?>
                                 <p><?php echo $t[
                                     "class_{$c["key"]}_text_{$n}"
                                 ]; ?></p>
                                 <?php endfor; ?>
                             </div>
                             <details class="class-more">
                                 <summary>
                                     <span class="class-more__open"><?php echo $t[
                                         "read_more"
                                     ]; ?></span>
                                     <span class="class-more__close"><?php echo $t[
                                         "read_less"
                                     ]; ?></span>
                                 </summary>
                                 <?php for ($n = 2; $n <= $c["texts"]; $n++): ?>
                                 <p><?php echo $t[
                                     "class_{$c["key"]}_text_{$n}"
                                 ]; ?></p>
                                 <?php endfor; ?>
                             </details>
                             <?php endif; ?>
                         </div>
                         <ul class="class-detail__tags">
                             <?php foreach (
                                 $t["class_{$c["key"]}_tags"]
                                 as $tag
                             ): ?>
                             <li><?php echo $tag; ?></li>
                             <?php endforeach; ?>
                         </ul>
                     </div>
                     <?php endforeach; ?>
                     <a href="#contacto" class="btn hero-reserve-btn"><?php echo $t[
                         "hero_cta_primary"
                     ]; ?></a>
                 </div>
             </div>
         </div>
     </div>
 </section>