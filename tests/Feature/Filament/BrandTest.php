<?php

it('shows "ADMIN - NTW PONTO" on the admin login page', function () {
    $this->get('/admin/login')->assertSee('ADMIN - NTW PONTO');
});
