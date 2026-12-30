<?php if (!isset($ceStaffRole)) { http_response_code(404); exit; } ?>
        </main>
        <footer class="admin-page-footer">Classic Events &nbsp; · &nbsp; <?=$ceStaffRole?> &nbsp; · &nbsp; <?=date('Y')?></footer>
    </div>
</div>
<dialog class="staff-modal" aria-labelledby="confirm-title"><h2 id="confirm-title">Confirm change</h2><p></p><form method="dialog" class="staff-actions"><button value="cancel" class="staff-secondary" autofocus>Go back</button><button value="confirm">Confirm</button></form></dialog>
</body>
</html>
