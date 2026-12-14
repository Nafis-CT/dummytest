<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use App\Helpers\Datatables\Datatables;
use App\Models\MCustomer;
use App\Models\MUser;
use CodeIgniter\HTTP\ResponseInterface;
use Exception;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Fpdf\Fpdf;

class Customer extends BaseController
{
    protected $customerModel;
    protected $bc;
    protected $db;
    public function __construct()
    {
        $this->customerModel = new MCustomer();
        $this->db = db_connect();
        $this->bc = [
            [
                'Setting',
                'Customer'
            ]
        ];
    }

    public function index()
    {
        return view('master/customer/v_customer', [
            'title' => 'Customer',
            'akses' => null,
            'breadcrumb' => $this->bc,
            'section' => 'Setting User',
        ]);
    }

    public function viewLogin()
    {
        return view('login/v_login', [
            'title' => 'Login'
        ]);
    }

    public function loginAuth()
    {
        $username = $this->request->getPost('username');
        $password = $this->request->getPost('password');
        $res = array();
        $this->db->transBegin();
        try {
            if (empty($username) || empty($password)) throw new Exception("Username atau Password harus diisi!");
            $row = $this->customerModel->getByName($username);
            if (empty($row)) throw new Exception("User tidak terdaftar di sistem!");
            if (password_verify($password, $row['password'])) {
                setSession('userid', $row['id']);
                setSession('name', $row['fullname']);
                $res = [
                    'sukses' => '1',
                    'pesan' => 'Berhasil Login',
                    'link' => base_url('user'),
                    'dbError' => db_connect()->error()
                ];
            } else {
                throw new Exception("Password user salah, coba lagi!");
            }
        } catch (Exception $e) {
            $res = [
                'sukses' => '0',
                'pesan' => $e->getMessage(),
                'traceString' => $e->getTraceAsString(),
                'dbError' => db_connect()->error()
            ];
        }
        $this->db->transComplete();
        echo json_encode($res);
    }

    public function datatable() //siapkan respon json tabel customer yang dimuat datatables
    {
        $table = Datatables::method([MCustomer::class, 'datatable'], 'searchable')->make(); //minta helper DataTables mengambil data dari method datatable() pada model MCustomer
                                                                                            //searchable() untuk konfigurasi kolom pencarian

        $table->updateRow(function ($db, $no) { //mengubah setiap hasil database menjadi format baris
                                                //$db = data customer
                                                //$no = nomor urut baris
            //buka form edit
            $btn_edit = "<button type='button' class='btn btn-sm btn-warning' onclick=\"modalForm('Update Customer - " . $db->customername . "', 'modal-lg', '" . getURL('customer/form/' . ($db->id)) . "', {identifier: this})\"><i class='bx bx-edit-alt'></i></button>";

            //buka konfirmasi hapus
            $btn_hapus = "<button type='button' class='btn btn-sm btn-danger' onclick=\"modalDelete('Delete Customer - " . $db->customername . "', {'link':'" . getURL('customer/delete') . "', 'id':'" . encrypting($db->id) . "', 'pagetype':'table'})\"><i class='bx bx-trash'></i></button>";

            //buka modal ganti alamat dan kirim ID customer ke route customer/formAlamat/{id}
            $btn_edit_alamat = "<button type='button' class='btn btn-sm btn-info' onclick=\"modalForm('Ganti Alamat Customer', 'modal-xl', '" . getURL('customer/formAlamat/' . $db->id) . "', {identifier: this})\"><i class='bx bx-map'></i></button>";

            $defaultPhoto = base_url('images/customer-placeholder.svg');
            $photoPath = !empty($db->filepath) ? base_url($db->filepath) : $defaultPhoto;
            $foto_profil = "<img src='" . htmlspecialchars($photoPath, ENT_QUOTES, 'UTF-8') . "' onerror=\"this.onerror=null;this.src='" . htmlspecialchars($defaultPhoto, ENT_QUOTES, 'UTF-8') . "';\" alt='Foto Customer' width='50' height='50' style='border-radius: 50%; object-fit: cover;'>";

            return [
                $no,
                $foto_profil,
                $db->customername,
                $db->address,
                $db->phone,
                $db->email,
                "<div style='display:flex;align-items:center;justify-content:center;'>$btn_edit&nbsp;$btn_edit_alamat&nbsp;$btn_hapus</div>"
            ];
        });
        $table->toJson(); //mengubah hasil akhir menjadi json untuk dikirim ke DataTables
    }

    public function forms($customerid = '')
    {
        $form_type = (empty($customerid) ? 'add' : 'edit');
        $row = [];
        if ($customerid != '') {
            $customerid = decrypting($customerid);
            $row = $this->customerModel->getOne($customerid);
        }
        $dt['view'] = view('master/customer/v_form', [
            'form_type' => $form_type,
            'row' => $row,
            'id' => $customerid
        ]);
        $dt['csrfToken'] = csrf_hash();
        echo json_encode($dt);
    }

    public function formAlamat($customerid) //siapkan isi modal dan mengembalikannya sebagai json
                                            //method dipanggil di route customer/formAlamat/{id}
    {
        if (!ctype_digit((string) $customerid) || (int) $customerid < 1) {
            echo json_encode([
                'error' => 'ID customer tidak valid',
                'csrfToken' => csrf_hash()
            ]);
            return;
        }

        $row = $this->customerModel->getOne($customerid);
        if (empty($row)) {
            echo json_encode([
                'error' => 'Customer tidak ditemukan',
                'csrfToken' => csrf_hash()
            ]);
            return;
        }

        $customers = $this->customerModel->datatable()
            ->select('us.id, us.customername, us.address')
            ->orderBy('us.customername', 'ASC')
            ->get()
            ->getResultArray();

        echo json_encode([
            'view' => view('master/customer/v_form_alamat', [
                'form_type' => 'edit',
                'row' => $row,
                'id' => $customerid,
                'customers' => $customers
            ]),
            'csrfToken' => csrf_hash()
        ]);
    }

    public function updateAlamat()
    {
        $customerid = $this->request->getPost('customerid');
        $alamat = trim((string) $this->request->getPost('alamat'));
        $res = [];

        $this->db->transBegin();
        try {
            if (!ctype_digit((string) $customerid) || (int) $customerid < 1) {
                throw new Exception('ID customer tidak valid!');
            }
            if (empty($alamat)) {
                throw new Exception('Alamat masih kosong!');
            }
            if (!preg_match('/^[a-zA-Z0-9\s\-\.,\!]+$/', $alamat)) {
                throw new Exception('Alamat mengandung karakter yang tidak diperbolehkan! Hanya huruf, angka, spasi, dan tanda - . , ! yang boleh digunakan.');
            }
            if (empty($this->customerModel->getOne($customerid))) {
                throw new Exception('Customer tidak ditemukan!');
            }

            $userId = getSession('userid'); //ambil id pengguna yang login
            $detailInserted = $this->db->table('mscustomerdt')->insert([ //buat baris baru pada mscustomerdt untuk mencatat perubahan alamat
                'headerid' => (int) $customerid, // ID customer yang terpilih. penghubung logis ke mscustomer
                'address' => $alamat, 
                'createdby' => $userId,
                'updatedby' => $userId
            ]);
            if (!$detailInserted) {
                throw new Exception('Alamat baru gagal dicatat.');
            }

            $updated = $this->customerModel->edit([ //upd alamat di tabel mscustomer jika pencatatan mscustomerdt berhasil
                'address' => $alamat,
                'updateddate' => date('Y-m-d H:i:s'),
                'updatedby' => $userId
            ], $customerid);
            if (!$updated) {
                throw new Exception('Alamat customer gagal diperbarui.');
            }

            $res = [
                'sukses' => '1',
                'pesan' => 'Alamat customer berhasil diperbarui dan dicatat.',
                'csrfToken' => csrf_hash()
            ];
            $this->db->transCommit(); //jika operasi berhasil maka ini dijalankan
        } catch (Exception $e) {
            $res = [
                'sukses' => '0',
                'pesan' => $e->getMessage(),
                'csrfToken' => csrf_hash()
            ];
            $this->db->transRollback(); //jika operasi gagal
        }
        $this->db->transComplete(); //menyelesaikan status transaksi
        echo json_encode($res); //kirim respon json. sopo iku jason
    }

    public function addData()
    {
        $foto = $this->request->getFile('foto'); // Ambil file foto
        $nama = $this->request->getPost('nama');
        $alamat = $this->request->getPost('alamat');
        $telepon = $this->request->getPost('telepon');
        $email = $this->request->getPost('email');
        $res = array();

        $this->customerModel->transBegin();
        try {
            if (!$foto->isValid()) throw new Exception("Foto tidak valid!");
            
            if (empty($nama)) throw new Exception("Nama dibutuhkan!");
            if ( !preg_match('/^[a-zA-Z0-9\s\-\(\)\&\.,]+$/', $nama)) {
                throw new Exception("Nama mengandung karakter yang tidak diperbolehkan! Hanya huruf, angka, spasi, dan tanda - ( ) & . , yang boleh digunakan.");
            } 

            if (empty($alamat)) throw new Exception("Alamat masih kosong!");
            if ( !preg_match('/^[a-zA-Z0-9\s\-\.,\!]+$/', $alamat)) {
                throw new Exception("Alamat mengandung karakter yang tidak diperbolehkan! Hanya huruf, angka, spasi, dan tanda - . , ! yang boleh digunakan.");
            }

            if (empty($telepon)) throw new Exception("Telephone masih kosong!");
            if ( !preg_match('/^[0-9\+\-\s]+$/', $telepon)) {
                throw new Exception("Nomor Telephone mengandung karakter yang tidak diperbolehkan! Hanya angka, spasi, dan tanda + - yang boleh digunakan.");
            }

            if (empty($email)) throw new Exception("Email masih kosong!");
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw new Exception("Format email tidak valid!");
            }

            // Validasi ekstensi file
            $allowedExtensions = ['jpg', 'jpeg', 'png'];
            $extension = $foto->getExtension();
            if (!in_array($extension, $allowedExtensions)) {
                throw new Exception("Format foto tidak valid, hanya jpg, jpeg, dan png yang diperbolehkan!");
            }

            // Generate nama file unik untuk foto
            $newName = $foto->getRandomName();
            $foto->move('uploads/customers/', $newName); // Pindahkan file ke folder uploads/customers/
            $filePath = 'uploads/customers/' . $newName; // Path file yang disimpan

            // Simpan data ke database
            $this->customerModel->store([
                'filepath' => $filePath,
                'customername' => $nama,
                'address' => $alamat,
                'phone' => $telepon,
                'email' => $email,
                'createddate' => date('Y-m-d H:i:s'),
                'createdby' => getSession('userid'),
                'updateddate' => date('Y-m-d H:i:s'),
                'updatedby' => getSession('userid'),
            ]);

            $res = [
                'sukses' => '1',
                'pesan' => 'Sukses menambahkan Customer',
                'dbError' => db_connect()
            ];
            $this->customerModel->transCommit();
        } catch (Exception $e) {
            $res = [
                'sukses' => '0',
                'pesan' => $e->getMessage(),
                'traceString' => $e->getTraceAsString(),
                'dbError' => db_connect()->error()
            ];
            $this->customerModel->transRollback();
        }
        $this->customerModel->transComplete();
        echo json_encode($res);
    }

    public function updateData()
    {
        $customerid = $this->request->getPost('customerid');
        $foto = $this->request->getFile('foto');
        $nama = $this->request->getPost('nama');
        $alamat = $this->request->getPost('alamat');
        $telepon = $this->request->getPost('telepon');
        $email = $this->request->getPost('email');
        $res = array();

        $this->customerModel->transBegin();
        try {
            if (empty($customerid)) throw new Exception("ID customer tidak ditemukan!");
            if (empty($nama)) throw new Exception("Nama masih kosong!");
            if ( !preg_match('/^[a-zA-Z0-9\s\-\(\)\&\.,]+$/', $nama)) {
                throw new Exception("Nama mengandung karakter yang tidak diperbolehkan! Hanya huruf, angka, spasi, dan tanda - ( ) & . , yang boleh digunakan.");
            }
            if (empty($alamat)) throw new Exception("Alamat masih kosong!");
            if ( !preg_match('/^[a-zA-Z0-9\s\-\.,\!]+$/', $alamat)) {
                throw new Exception("Alamat mengandung karakter yang tidak diperbolehkan! Hanya huruf, angka, spasi, dan tanda - . , ! yang boleh digunakan.");
            }
            if (empty($telepon)) throw new Exception("Telepon masih kosong!");
            if ( !preg_match('/^[0-9\+\-\s]+$/', $telepon)) {
                throw new Exception("Nomor Telephone mengandung karakter yang tidak diperbolehkan! Hanya angka, spasi, dan tanda + - yang boleh digunakan.");
            }
            if (empty($email)) throw new Exception("Email masih kosong!");
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw new Exception("Format email tidak valid!");
            }

            $data = [
                'customername' => $nama,
                'address' => $alamat,
                'phone' => $telepon,
                'email' => $email,
                'updateddate' => date('Y-m-d H:i:s'),
                'updatedby' => getSession('userid'),
            ];

            if ($foto->isValid()) {
                // Validasi ekstensi file
                $allowedExtensions = ['jpg', 'jpeg', 'png'];
                $extension = $foto->getExtension();
                if (!in_array($extension, $allowedExtensions)) {
                    throw new Exception("Format foto tidak valid, hanya jpg, jpeg, dan png yang diperbolehkan!");
                }

                // Hapus file lama jika ada
                $oldFilePath = $this->customerModel->getOne($customerid)['filepath'];
                if (file_exists($oldFilePath)) {
                    unlink($oldFilePath);
                }

                // Simpan file baru
                $newName = $foto->getRandomName();
                $foto->move('uploads/customers/', $newName);
                $data['filepath'] = 'uploads/customers/' . $newName;
            }

            $this->customerModel->edit($data, $customerid);
            $res = [
                'sukses' => '1',
                'pesan' => 'Sukses update user baru',
                'dbError' => db_connect()
            ];
            $this->db->transCommit();
        } catch (Exception $e) {
            $res = [
                'sukses' => '0',
                'pesan' => $e->getMessage(),
                'traceString' => $e->getTraceAsString(),
                'dbError' => db_connect()->error()
            ];
            $this->db->transRollback();
        }
        $this->db->transComplete();
        echo json_encode($res);
    }

    public function deleteData()
    {
        $customerid = $this->request->getPost('id');
        $res = array();
        $this->db->transBegin();
        try {
            if (empty($customerid)) throw new Exception("ID Customer tidak ditemukan!");

            $customerid = decrypting($customerid);
            $row = $this->customerModel->getOne($customerid);

            if (empty($row)) throw new Exception("User tidak terdaftar di sistem!");

            $this->customerModel->destroy('id', $customerid);

            $res = [
                'sukses' => '1',
                'pesan' => 'Data berhasil dihapus!',
                'dbError' => db_connect()->error()
            ];
            $this->db->transCommit();
        } catch (Exception $e) {
            $res = [
                'sukses' => '0',
                'pesan' => $e->getMessage(),
                'traceString' => $e->getTraceAsString(),
                'dbError' => db_connect()->error()
            ];
            $this->db->transRollback();
        }
        $this->db->transComplete();
        echo json_encode($res);
    }

    public function exportExcel()
    {
        $customer = $this->customerModel->datatable()->get()->getResultArray();
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        $sheet->setCellValue('A1', 'Data Customer')
            ->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->mergeCells('A1:F1');

        $sheet->setCellValue('A2', 'No')
            ->setCellValue('B2', 'Foto')
            ->setCellValue('C2', 'Nama')
            ->setCellValue('D2', 'Alamat')
            ->setCellValue('E2', 'Telephone')
            ->setCellValue('F2', 'Email');

        $sheet->getColumnDimension('A')->setWidth(5);
        $sheet->getColumnDimension('B')->setWidth(55);
        $sheet->getColumnDimension('C')->setWidth(30);
        $sheet->getColumnDimension('D')->setWidth(30);
        $sheet->getColumnDimension('E')->setWidth(15);
        $sheet->getColumnDimension('F')->setWidth(30);

        $borderArray = [
            'borders' => [
                'top' => ['borderStyle' => Border::BORDER_THIN],
                'bottom' => ['borderStyle' => Border::BORDER_THIN],
                'left' => ['borderStyle' => Border::BORDER_THIN],
                'right' => ['borderStyle' => Border::BORDER_THIN],
            ]
        ];
        $sheet->getStyle('A2:F2')->applyFromArray($borderArray);
        $sheet->getStyle('A2:F2')->getFont()->setBold(true);


        $row = 3;
        foreach ($customer as $index => $rowData) {
            $sheet->setCellValue("A$row", $index + 1)
                ->setCellValue("B$row", $rowData['filepath'])
                ->setCellValue("C$row", $rowData['customername'])
                ->setCellValue("D$row", $rowData['address'])
                ->setCellValue("E$row", $rowData['phone'])
                ->setCellValue("F$row", $rowData['email']);

            $sheet->getStyle("A$row:F$row")->applyFromArray($borderArray);
            $row++;
        }

        $writer = new Xlsx($spreadsheet);
        $filename = 'data_customer.xlsx';

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="' . $filename . '"');
        header('Cache-Control: max-age=0');
        $writer->save('php://output');
        exit;
    }

    public function printPDF()
    {
        $pdf = new Fpdf();
        $pdf->AddPage('L'); // Set landscape orientation
        $pdf->SetFont('Arial', 'B', 12);

        // Header
        $pdf->Cell(10, 10, 'No', 1, 0, 'C');
        $pdf->Cell(50, 10, 'Filepath', 1, 0, 'C');
        $pdf->Cell(50, 10, 'Nama', 1, 0, 'C');
        $pdf->Cell(80, 10, 'Email', 1, 0, 'C');
        $pdf->Cell(60, 10, 'Alamat', 1, 0, 'C');
        $pdf->Cell(40, 10, 'Telepon', 1, 1, 'C');

        $pdf->SetFont('Arial', '', 12);
        $datas = $this->customerModel->datatable()->get()->getResultArray();

        $no = 1;
        foreach ($datas as $row) {
            $pdf->Cell(10, 10, $no++, 1, 0, 'C');

            // Filepath
            $x = $pdf->GetX();
            $y = $pdf->GetY();
            $pdf->MultiCell(50, 10, $row['filepath'], 1, 'L');
            $pdf->SetXY($x + 50, $y);

            // Nama
            $x = $pdf->GetX();
            $pdf->MultiCell(50, 10, $row['customername'], 1, 'L');
            $pdf->SetXY($x + 50, $y);

            // Email
            $x = $pdf->GetX();
            $pdf->MultiCell(80, 10, $row['email'], 1, 'L');
            $pdf->SetXY($x + 80, $y);

            // Alamat
            $x = $pdf->GetX();
            $pdf->MultiCell(60, 10, $row['address'], 1, 'L');
            $pdf->SetXY($x + 60, $y);

            // Telepon
            $pdf->Cell(40, 10, $row['phone'], 1, 1, 'L');
        }

        $pdf->Output('D', 'data_customer.pdf');
        exit;
    }

        public function formImport()
    {
        $dt['view'] = view('master/customer/v_import', []);
        $dt['csrfToken'] = csrf_hash();
        echo json_encode($dt);
    }


    public function importExcel()
    {
        $datas = json_decode($this->request->getPost('datas'), true);
        $this->db->transBegin();

        try {
            if (!is_array($datas) || empty($datas)) {
                throw new Exception('No customer data was received.');
            }

            $skippedRows = [];
            foreach ($datas as $dt) {
                if (!is_array($dt) || count($dt) < 4) {
                    $skippedRows[] = [
                        'row' => is_array($dt) ? ($dt[4] ?? null) : null,
                        'reason' => 'Expected customer name, address, telephone, and email columns.'
                    ];
                    continue;
                }

                $customerName = trim((string) ($dt[0] ?? ''));
                $address = trim((string) ($dt[1] ?? ''));
                $phone = trim((string) ($dt[2] ?? ''));
                $email = trim((string) ($dt[3] ?? ''));
                $photoPath = trim((string) ($dt[4] ?? ''));
                $photoPath = str_replace('\\', '/', $photoPath);
                $reason = null;

                if ($customerName === '') {
                    $reason = 'Customer name is required.';
                } elseif ($address === '') {
                    $reason = 'Address is required.';
                } elseif ($phone === '') {
                    $reason = 'Telephone is required.';
                } elseif (!preg_match('/^[0-9+\s().-]+$/', $phone)) {
                    $reason = 'Telephone contains unsupported characters.';
                } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $reason = 'Email is missing or invalid.';
                }

                if ($reason !== null) {
                    $skippedRows[] = [
                        'row' => $dt[5] ?? null,
                        'reason' => $reason
                    ];
                    continue;
                }

                $filepath = '';
                if ($photoPath !== '') {
                    if (!preg_match('~\Auploads/customers/[A-Za-z0-9_-][A-Za-z0-9._-]*\z~', $photoPath)) {
                        throw new Exception('Invalid customer photo path at Excel row ' . ($dt[5] ?? '?') . '.');
                    }

                    $publicPhotoPath = FCPATH . $photoPath;
                    if (is_file($publicPhotoPath)) {
                        $filepath = $photoPath;
                    } else {
                        $legacyPhotoPath = ROOTPATH . $photoPath;
                        if (!is_file($legacyPhotoPath)) {
                            throw new Exception('Customer photo was not found for Excel row ' . ($dt[5] ?? '?') . ': ' . $photoPath);
                        }

                        $photoDirectory = dirname($publicPhotoPath);
                        if (!is_dir($photoDirectory) && !mkdir($photoDirectory, 0755, true) && !is_dir($photoDirectory)) {
                            throw new Exception('Unable to create the public customer photo directory.');
                        }
                        if (!copy($legacyPhotoPath, $publicPhotoPath)) {
                            throw new Exception('Unable to copy the customer photo for Excel row ' . ($dt[5] ?? '?') . '.');
                        }

                        $filepath = $photoPath;
                    }
                }

                if ($filepath !== '') {
                    $existingCustomer = $this->db->table('mscustomer')
                        ->select('id, filepath')
                        ->where('email', $email)
                        ->get()
                        ->getRowArray();

                    if (!empty($existingCustomer)) {
                        $existingPhotoPath = str_replace('\\', '/', (string) $existingCustomer['filepath']);
                        $existingPhotoExists = preg_match(
                            '~\Auploads/customers/[A-Za-z0-9_-][A-Za-z0-9._-]*\z~',
                            $existingPhotoPath
                        ) && is_file(FCPATH . $existingPhotoPath);

                        if (!$existingPhotoExists) {
                            $updated = $this->db->table('mscustomer')
                                ->where('id', $existingCustomer['id'])
                                ->update([
                                    'filepath' => $filepath,
                                    'updateddate' => date('Y-m-d H:i:s'),
                                    'updatedby' => getSession('userid'),
                                ]);
                            if (!$updated) {
                                throw new Exception('Unable to update the customer photo for Excel row ' . ($dt[5] ?? '?') . '.');
                            }
                        }

                        continue;
                    }
                }

                if (!$this->customerModel->store([
                    'filepath' => $filepath,
                    'customername' => $customerName,
                    'address' => $address,
                    'phone' => $phone,
                    'email' => $email,
                    'createddate' => date('Y-m-d H:i:s'),
                    'createdby' => getSession('userid'),
                    'updateddate' => date('Y-m-d H:i:s'),
                    'updatedby' => getSession('userid'),
                ])) {
                    throw new Exception('Failed to import customer: ' . $customerName);
                }
            }

            $this->db->transCommit();
            $res = [
                'sukses' => '1',
                'undfhcustomer' => count($skippedRows),
                'skippedRows' => $skippedRows,
                'csrfToken' => csrf_hash()
            ];
        } catch (Exception $e) {
            $this->db->transRollback();
            $res = [
                'sukses' => '0',
                'pesan' => $e->getMessage(),
                'csrfToken' => csrf_hash()
            ];
        }

        echo json_encode($res);
    }

    public function logOut()
    {
        $this->db->transBegin();
        try {
            session()->destroy();
            $res = [
                'sukses' => '1',
                'pesan' => 'Berhasil Logout',
                'link' => ('login/v_login')
            ];
        } catch (Exception $e) {
            $res = [
                'sukses' => '0',
                'pesan' => $e->getMessage(),
                'traceString' => $e->getTraceAsString()
            ];
        }
        $this->db->transComplete();
        echo json_encode($res);
    }
}
