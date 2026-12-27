<style>

    .image-upload-area{
        border:2px dashed #ddd;
        border-radius:8px;
        padding:20px;
        text-align:center;
        background:#f9f9f9;
        transition:all .3s ease;
        cursor:pointer;
    }

    .image-upload-area:hover{
        border-color:#007bff;
        background:#f0f8ff;
    }

    .gallery-preview{
        display:flex;
        flex-wrap:wrap;
        gap:10px;
        margin-top:15px;
    }

    .gallery-item{
        position:relative;
        border:1px solid #ddd;
        border-radius:4px;
        overflow:hidden;
        background:#fff;
    }

    .gallery-item img{
        width:100px;
        height:100px;
        object-fit:cover;
    }

    .gallery-item .remove-btn{
        position:absolute;
        top:5px;
        right:5px;
        background:red;
        color:#fff;
        border:none;
        border-radius:50%;
        width:22px;
        height:22px;
    }

</style>

