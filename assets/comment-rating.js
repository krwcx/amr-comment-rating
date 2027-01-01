jQuery(document).ready(function ($) {
    $('#commentform').on('submit', function (e) {
        const ratingSelected = $('input[name="rating"]:checked').val();

        if (!ratingSelected || ratingSelected == 0) {
            e.preventDefault(); // Prevent form submission
            if (!$('.rating-error').length) {
                $('.amr-comment-rating-container').append('<p class="rating-error" style="color: red;">' + 
                    'خطأ: نرجو اختيار التقييم.' + 
                    '</p>');
            }
        } else {
            $('.rating-error').remove(); // Remove error if fixed
        }
    });
});
