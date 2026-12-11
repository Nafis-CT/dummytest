<form id="importexcel" style="padding-inline: 0px;">
    <div class="row">
        <div>
            <div class="form-group">
                <label class="required">Excel File</label>
                <input type="file" name="excelfile" id="excelfile" accept=".xlsx, .xls" class="form-input" style="padding: 8px;pointer-events: unset !important;">
            </div>
        </div>
    </div>
    <div id="loading-alltrans" class="hiding">
        <h4>
            <i class='bx bx-loader-circle bx-spin text-info'></i> Processing <span class="text-primary" id="totalsent">0</span> / <span id="alltotals" class="text-primary">100</span>
        </h4>
    </div>
    <div class="modal-footer dflex" style="justify-content: space-between !important;">
        <button style="margin: 0 !important;" class="btn btn-info dflex align-center justify-center" type="button" onclick="downloadTemplate()">
            <i class="bx bx-download margin-r-2"></i>
            <span class="fw-normal fs-7">Template</span>
        </button>
        <div style="margin-left: 0 !important; margin-right: 0 !important;" class="dflex">
            <button class="btn btn-warning dflex button-import align-center margin-r-2" type="button" onclick="close_modal('modaldetail')">
                <i class="bx bx-x margin-r-2"></i>
                <span class="fw-normal fs-7">Cancel</span>
            </button>
            <button class="btn btn-primary dflex button-import align-center" type="submit">
                <i class="bx bx-check margin-r-2"></i>
                <span class="fw-normal fs-7">Process</span>
            </button>
        </div>
    </div>
</form>
<script>
    function downloadTemplate() {
        const workbook = XLSX.utils.book_new();
        const worksheet = XLSX.utils.aoa_to_sheet([
            ['Project Name', 'Description', 'Start Date', 'End Date', 'File Path (optional)']
        ]);
        XLSX.utils.book_append_sheet(workbook, worksheet, 'Projects');
        XLSX.writeFile(workbook, 'Template Project.xlsx');
    }

    function normalizeProjectDate(value) {
        if (typeof value === 'number') {
            const date = XLSX.SSF.parse_date_code(value);
            if (!date) return '';
            return `${date.y}-${String(date.m).padStart(2, '0')}-${String(date.d).padStart(2, '0')}`;
        }

        if (value instanceof Date && !Number.isNaN(value.getTime())) {
            return `${value.getFullYear()}-${String(value.getMonth() + 1).padStart(2, '0')}-${String(value.getDate()).padStart(2, '0')}`;
        }

        const text = String(value || '').trim();
        let match = text.match(/^(\d{4})[-/](\d{1,2})[-/](\d{1,2})$/);
        if (match) {
            return `${match[1]}-${match[2].padStart(2, '0')}-${match[3].padStart(2, '0')}`;
        }

        match = text.match(/^(\d{1,2})[-/](\d{1,2})[-/](\d{4})$/);
        if (match) {
            let day = Number(match[1]);
            let month = Number(match[2]);
            if (day <= 12 && month > 12) {
                [day, month] = [month, day];
            }
            return `${match[3]}-${String(month).padStart(2, '0')}-${String(day).padStart(2, '0')}`;
        }

        return '';
    }

    async function importFile(file) {
        const workbook = XLSX.read(await file.arrayBuffer(), { cellDates: true });
        const worksheet = workbook.Sheets[workbook.SheetNames[0]];
        const sheetRows = XLSX.utils.sheet_to_json(worksheet, {
            header: 1,
            raw: true,
            defval: ''
        });

        if (sheetRows.length < 2) {
            throw new Error('The selected spreadsheet has no project rows.');
        }

        const headerAliases = {
            name: ['projectname', 'project', 'name'],
            description: ['description', 'projectdescription'],
            startDate: ['startdate', 'projectstartdate', 'start'],
            endDate: ['enddate', 'projectenddate', 'end'],
            filepath: ['filepath', 'file', 'image', 'imagepath']
        };
        let headerRowIndex = -1;
        let columnIndexes = null;

        for (let rowIndex = 0; rowIndex < Math.min(sheetRows.length, 10); rowIndex++) {
            const headers = sheetRows[rowIndex].map(value =>
                String(value).trim().toLowerCase().replace(/[^a-z0-9]/g, '')
            );
            const indexes = Object.keys(headerAliases).map(key =>
                headers.findIndex(header => headerAliases[key].indexOf(header) !== -1)
            );
            if (indexes.slice(0, 4).every(index => index !== -1)) {
                headerRowIndex = rowIndex;
                columnIndexes = indexes;
                break;
            }
        }

        if (headerRowIndex === -1) {
            headerRowIndex = 0;
            columnIndexes = [0, 1, 2, 3, -1];
        }

        const rows = sheetRows.slice(headerRowIndex + 1).map((row, offset) => {
            const values = columnIndexes.map(index =>
                index < 0 || row[index] === undefined ? '' : row[index]
            );
            return [
                values[0],
                values[1],
                normalizeProjectDate(values[2]),
                normalizeProjectDate(values[3]),
                values[4],
                headerRowIndex + offset + 2
            ];
        }).filter(row => row.slice(0, 5).some(value => String(value).trim() !== ''));

        if (rows.length === 0) {
            throw new Error('The selected spreadsheet has no project rows.');
        }

        $('#alltotals').text(formatRupiah(rows.length));
        const skippedRows = [];
        for (let offset = 0; offset < rows.length; offset += 500) {
            const response = await sendData(rows.slice(offset, offset + 500));
            skippedRows.push(...(response.skippedRows || []));
            $('#totalsent').text(formatRupiah(Math.min(offset + 500, rows.length)));
        }

        if (skippedRows.length > 0) {
            const details = skippedRows.map(item =>
                `Row ${item.row || '?'}: ${item.reason}`
            ).join(' ');
            showNotif('error', `${skippedRows.length} project row(s) skipped. ${details}`);
        } else {
            showNotif('success', 'Project import completed.');
        }
        setTimeout(() => {
            close_modal('modaldetail');
            tbl.ajax.reload();
        }, 250);
    }

    $(document).ready(function () {
        $('#importexcel').on('submit', function (e) {
            e.preventDefault();

            const file = $('#excelfile')[0].files[0];
            if (!file) {
                showNotif('error', 'Select an Excel file to import.');
                return;
            }

            $('.button-import').prop('disabled', true);
            $('#btn-close-modaldetail').addClass('hiding');
            $('#loading-alltrans').removeClass('hiding');
            $('#excelfile').prop('disabled', true);

            importFile(file).catch(function (error) {
                showNotif('error', error.message || 'Project import failed.');
                $('.button-import').prop('disabled', false);
                $('#btn-close-modaldetail').removeClass('hiding');
                $('#loading-alltrans').addClass('hiding');
                $('#excelfile').prop('disabled', false);
            });
            return false;
        });
    });

    function sendData(rows) {
        return $.ajax({
            url: '<?= getURL('project/importExcel') ?>',
            type: 'post',
            dataType: 'json',
            data: {
                datas: JSON.stringify(rows),
                <?= csrf_token() ?>: decrypter($("#csrf_token").val())
            }
        }).then(function (response) {
            if (!response || response.sukses != '1') {
                throw new Error((response && response.pesan) || 'Project import failed.');
            }

            if (response.csrfToken) {
                $("#csrf_token").val(encrypter(response.csrfToken));
            }
            return response;
        });
    }
</script>