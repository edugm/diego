<?php
require_once __DIR__ . "/booking-handler.php";
$days = bookingOpenDays();

function bookingH($value)
{
    return htmlspecialchars($value, ENT_QUOTES, "UTF-8");
}

function bookingChip($name, $value, $title, $sub = "")
{
    echo '<label class="chip"><input type="radio" name="' .
        $name .
        '" value="' .
        bookingH($value) .
        '">';
    echo '<span class="chip__box">' . bookingH($title);
    echo $sub !== "" ? "<small>" . bookingH($sub) . "</small>" : "";
    echo "</span></label>";
}

$bookingStatus = null;
$bookingMessage = "";

if (
    $_SERVER["REQUEST_METHOD"] === "POST" &&
    ($_POST["form"] ?? "") === "booking"
) {
    $result = processBookingSubmission(
        $_POST,
        $translations,
        $t,
        $days,
    );
    saveBookingSubmission($_POST, $translations, $t, $days);
    $bookingStatus = $result["status"];
    $bookingMessage = $result["message"];
}
?>
<section id="contacto">
    <div class="section-heading">
        <h2><?php echo bookingH($t["booking_title"]); ?></h2>
    </div>
    <div class="section section-alt booking-section">
        <div class="container">
            <div class="booking-card">
                <div class="booking-card__form">
                    <div id="booking-form-message"
                        class="form-message<?php echo $bookingStatus
                            ? " form-message--" . bookingH($bookingStatus)
                            : ""; ?>"
                        role="status" aria-live="polite" <?php echo $bookingStatus
                            ? ""
                            : "hidden"; ?>>
                        <?php echo bookingH($bookingMessage); ?>
                    </div>
                    <form class="booking-form" method="post" action="#contacto"
                        data-endpoint="/includes/booking-submit.php"
                        data-save-endpoint="/includes/booking-save.php"
                        data-loading-message="<?php echo bookingH(
                            $t["booking_sending"],
                        ); ?>"
                        data-error-message="<?php echo bookingH(
                            $t["booking_err_send"],
                        ); ?>">
                        <input type="hidden" name="form" value="booking">
                        <input type="hidden" name="locale" value="<?php echo bookingH(
                            $locale,
                        ); ?>">
                        <input class="booking-form__trap" type="text" name="website" tabindex="-1" autocomplete="off"
                            aria-hidden="true">

                        <fieldset>
                            <legend><?php echo bookingH(
                                $t["booking_class"],
                            ); ?></legend>
                            <div class="chips">
                                <?php foreach (
                                    $t["booking_classes"]
                                    as $value => $title
                                ) {
                                    bookingChip("class", $value, $title);
                                } ?>
                            </div>
                        </fieldset>

                        <fieldset>
                            <legend><?php echo bookingH(
                                $t["booking_level"],
                            ); ?></legend>
                            <div class="chips">
                                <?php foreach (
                                    $t["booking_levels"]
                                    as $value => $title
                                ) {
                                    bookingChip("level", $value, $title);
                                } ?>
                            </div>
                        </fieldset>

                        <fieldset>
                            <legend><?php echo bookingH(
                                $t["booking_day"],
                            ); ?></legend>
                            <div class="chips">
                                <?php foreach ($days as $value => $d) {
                                    [$top, $bottom] = bookingDayLabel($t, $d);
                                    bookingChip("day", $value, $top, $bottom);
                                } ?>
                            </div>
                            <p class="booking-form__hint"><?php echo bookingH(
                                $t["booking_open_days"],
                            ); ?></p>
                        </fieldset>

                        <fieldset>
                            <legend><?php echo bookingH(
                                $t["booking_slot"],
                            ); ?></legend>
                            <div class="chips">
                                <?php foreach (
                                    $t["booking_slots"]
                                    as $value => [$title, $sub]
                                ) {
                                    bookingChip("slot", $value, $title, $sub);
                                } ?>
                            </div>
                        </fieldset>

                        <div class="booking-form__field">
                            <label for="booking-name"><?php echo bookingH(
                                $t["booking_name"],
                            ); ?></label>
                            <input id="booking-name" name="name" type="text" maxlength="100" autocomplete="name">
                        </div>

                        <div class="booking-form__field">
                            <label for="booking-email"><?php echo bookingH(
                                $t["booking_email"],
                            ); ?> *</label>
                            <input id="booking-email" name="email" type="email" autocomplete="email" required>
                        </div>

                        <button class="btn hero-reserve-btn" type="submit"><?php echo bookingH(
                            $t["booking_submit"],
                        ); ?></button>
                    </form>
                </div>
            </div>
        </div>
</section>