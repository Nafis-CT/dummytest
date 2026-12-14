<form id="form-customer" style="padding-inline: 0px;" enctype="multipart/form-data">
    <input type="hidden" name="customerid" value="<?= esc($id) ?>">
    <div class="form-group">
        <label class="required">Alamat</label>
        <input type="text" class="form-input fs-7" id="alamat" name="alamat" value="<?= esc(($form_type == 'edit') ? $row['address'] : '') ?>" placeholder="Masukan Alamat Customer" required>
    </div>

    <h5 class="margin-t-2">Daftar Customer</h5>
    <div class="table-responsive margin-t-14p" style="max-height: 320px; overflow-y: auto;">
        <table class="table table-bordered fs-7 w-100" id="customer-address-list">
            <thead>
                <tr>
                   
                    <td class="tableheader">ID</td>
                    <td class="tableheader">Nama</td>
                    <td class="tableheader">Alamat</td>
                     <td class="tableheader">Pilih</td>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($customers as $customer): ?>
                    <tr class="<?= (int) $customer['id'] === (int) $id ? 'table-primary' : '' ?>">
                        
                        <td><?= esc($customer['id']) ?></td>
                        <td><?= esc($customer['customername']) ?></td>
                        <td><?= esc($customer['address']) ?></td>
                        <td>
                            <input
                                type="checkbox"
                                class="js-customer-select"
                                value="<?= esc($customer['id']) ?>"
                                data-address="<?= esc($customer['address'], 'attr') ?>"
                                aria-label="Pilih customer <?= esc($customer['customername'], 'attr') ?>"
                                <?= (int) $customer['id'] === (int) $id ? 'checked' : '' ?>>
                        </td>
                    </tr>
                <?php endforeach ?>
            </tbody>
        </table>
    </div>

    <input type="hidden" id="csrf_token_form" name="<?= csrf_token() ?>" value="<?= csrf_hash() ?>">
    <div class="modal-footer">
        <button type="button" class="btn btn-warning dflex align-center" onclick="return resetForm('form-customer')">
            <i class="bx bx-revision margin-r-2"></i>
            <span class="fw-normal fs-7">Reset</span>
        </button>
        <button type="button" id="btn-submit" class="btn btn-primary dflex align-center">
            <i class="bx bx-check margin-r-2"></i>
            <span class="fw-normal fs-7"><?= ($form_type == 'edit' ? 'Update' : 'Save') ?></span>
        </button>
    </div>
</form>
<script>
    $(document).ready(function() {
        const customerAddressTable = $('#customer-address-list').DataTable({
            destroy: true,
            ordering: true,
            order: [[0, 'asc']],
            columnDefs: [{
                targets: 3,
                orderable: false,
                searchable: false
            }, {
                targets: '_all',
                orderSequence: ['asc', 'desc']
            }],
            paging: false,
            searching: false,
            info: false,
            lengthChange: false,
            autoWidth: false
        });

        $('#customer-address-list').on('change', '.js-customer-select', function() {
            const selected = this.checked ? this : null;

            $('#customer-address-list .js-customer-select').not(this).prop('checked', false);
            $('#customer-address-list tbody tr').removeClass('table-primary');

            if (selected) {
                $('input[name="customerid"]').val(selected.value);
                $('#alamat').val(selected.dataset.address);
                $(selected).closest('tr').addClass('table-primary');
            } else {
                $('input[name="customerid"]').val('');
            }
        });

        $('#btn-submit').click(function() {
            $('#form-customer').trigger('submit');
        });

        $("#form-customer").on('submit', function(e) {
            e.preventDefault();
            if (!$('input[name="customerid"]').val()) {
                showNotif('error', 'Pilih customer yang alamatnya ingin diubah.');
                return false;
            }

            let csrf = decrypter($("#csrf_token").val());
            $("#csrf_token_form").val(csrf);
            let link = "<?= getURL('customer/updateAlamat') ?>";
            let data = new FormData(this);
            $.ajax({
                type: 'post',
                url: link,
                data: data,
                dataType: "json",
                processData: false,
                contentType: false,
                success: function(response) {
                    $("#csrf_token").val(encrypter(response.csrfToken));
                    $("#csrf_token_form").val("");
                    let notif = response.sukses == 1 ? 'success' : 'error';
                    showNotif(notif, response.pesan);
                    if (response.sukses == 1) {
                        const customerId = $('input[name="customerid"]').val();
                        const newAddress = $('#alamat').val();
                        const selectedCheckbox = $('#customer-address-list .js-customer-select').filter(function() {
                            return this.value === customerId;
                        }).get(0);

                        if (selectedCheckbox) {
                            selectedCheckbox.dataset.address = newAddress;
                            const selectedRow = $(selectedCheckbox).closest('tr');
                            customerAddressTable.cell(selectedRow.get(0), 2).data(newAddress).draw(false);
                        }

                        tbl.ajax.reload();
                    }
                },
                error: function(xhr, ajaxOptions, thrownError) {
                    showError(thrownError + ", please contact administrator for further assistance.");
                }
            });
            return false;
        });
    });
</script>