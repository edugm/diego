 <?php $classes = [
     [
         "key" => "strength",
         "img" => "DSC05260.jpeg",
         "alt" => "Clase de fuerza",
         "texts" => 2,
         "duration" => 60,
     ],
     [
         "key" => "move",
         "img" => "DSC055733.jpg",
         "alt" => "Clase de movimiento",
         "texts" => 3,
         "duration" => 90,
     ],
     [
         "key" => "handstand",
         "img" => "EB993017-8059-467C-BDB1-CD0100FFD5992.png",
         "alt" => "Práctica de handstand",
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
                 <figure class="class-stage__item" data-i="<?php echo $i; ?>">
                     <img src="<?php echo $baseUrl; ?>/assets/images/WEB/<?php echo $c[
    "img"
]; ?>" alt="<?php echo $c["alt"]; ?>">
                     <figcaption>
                         <h3><?php echo $t["class_{$c["key"]}_title"]; ?></h3>
                         <p><?php echo $t["class_{$c["key"]}_lead"]; ?></p>
                     </figcaption>
                 </figure>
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
                             <p><?php echo $t["class_{$c["key"]}_text_1"]; ?></p>
                             <?php if ($c["texts"] > 1): ?>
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