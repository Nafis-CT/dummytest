<form id="form-customer" style="padding-inline: 0px;" enctype="multipart/form-data">
    <input type="hidden" name="customerid" value="<?= esc($id) ?>"> //input hidden untuk menyimpan ID customer yang dipilih dari tabel daftar customer
    <div class="form-group">
        <label class="required">Alamat</label>
        <input type="text" class="form-input fs-7" id="alamat" name="alamat" value="<?= esc(($form_type == 'edit') ? $row['address'] : '') ?>" placeholder="Masukan Alamat Customer" required>
    </div>

    <h5 class="margin-t-2">Daftar Customer</h5>

    //tampil tabel mscustomer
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
        const customerAddressTable = $('#customer-address-list').DataTable({ //inisialisasi DataTable untuk tabel daftar customer
            destroy: true,
            ordering: true,
            order: [[0, 'asc']], //index col id
            columnDefs: [{ //atur perilaku col
                targets: 3, //menunjuk index col pilih
                orderable: false,
                searchable: false
            }, {
                targets: '_all', //menerapkan ordersequence ke semua col 
                orderSequence: ['asc', 'desc']
            }],
            paging: false,
            searching: false,
            info: false,
            lengthChange: false,
            autoWidth: false
        });


        //singkron pilihan checkbox dengan id customer dan field alamat form
        $('#customer-address-list').on('change', '.js-customer-select', function() {
            const selected = this.checked ? this : null; //menetapkan checkbox yang dipilih sebagai "selected"

            $('#customer-address-list .js-customer-select').not(this).prop('checked', false); //lepas centang dari semua checkbox lain. hanya satu checkbox yang terpilih
            $('#customer-address-list tbody tr').removeClass('table-primary'); //hapus highlight biru dari semua baris tabel. hanya satu baris yang dipilih yang akan di highlight

            if (selected) { //jika ada checkbox yang dipilih maka selected.value mengisi ID customer dan selected.dataset.address mengisi field #alamat 
                $('input[name="customerid"]').val(selected.value); //isi ID customer ke input hidden
                $('#alamat').val(selected.dataset.address); //isi alamat customer ke field #alamat
                $(selected).closest('tr').addClass('table-primary'); //.closest('tr') cari baris untuk highlight biru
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

            //ajax e brooooo
            $.ajax({

                //konfig AJAX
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
                        const customerId = $('input[name="customerid"]').val(); // ambil ID dari input name="customerid" 
                        const newAddress = $('#alamat').val(); //ambil alamat baru dari field #alamat
                        const selectedCheckbox = $('#customer-address-list .js-customer-select').filter(function() { //pilih checkbox customer di tabel modal
                            return this.value === customerId; //saring hingga nemu checkbox dgn ID sama dgn customerId
                        }).get(0); //ambil elemen checkbox DOM yang cocok

                        if (selectedCheckbox) { // row yang dipilih di checkbox
                            selectedCheckbox.dataset.address = newAddress;
                            const selectedRow = $(selectedCheckbox).closest('tr'); //ambil elemen baris checkbox
                            customerAddressTable.cell(selectedRow.get(0), 2).data(newAddress).draw(false); //2 = index baris kolom alamat
                                                                                                           //get(0) = ambil elemen DOM <tr> 
                                                                                                           //newAdddress ganti isi sel alamat index 2 alamat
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