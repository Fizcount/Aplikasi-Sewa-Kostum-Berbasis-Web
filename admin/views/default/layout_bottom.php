<?php
// layout_bottom.php
?>

    </div> <!-- end main-content -->
</div> <!-- end admin-container -->

<?php
// WAJIB: nutup output buffering dari layout_top.php
if (ob_get_level() > 0) {
    ob_end_flush();
}
?>

</body>
</html>
