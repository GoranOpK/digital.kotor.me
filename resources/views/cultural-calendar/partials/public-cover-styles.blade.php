{{-- Shared public cover presentation for events and manifestations. --}}
@once
    <style>
        .kk-show-layout {
            display: grid;
            grid-template-columns: 440px minmax(0, 1fr);
            align-items: start;
            min-height: 0;
        }
        .kk-show-photo {
            width: 440px;
            height: 330px;
            max-width: 100%;
            background: #f3f4f6;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            box-sizing: border-box;
        }
        .kk-show-photo img {
            width: 100%;
            height: 100%;
            max-width: 100%;
            max-height: 100%;
            object-fit: contain;
            object-position: center;
            display: block;
        }
        .kk-show-body {
            min-width: 0;
        }
        .kk-cover-card-image {
            width: 100%;
            height: 11rem;
            object-fit: contain;
            object-position: center;
            background: #f3f4f6;
            display: block;
        }
        @media (max-width: 768px) {
            .kk-show-layout {
                grid-template-columns: 1fr;
            }
            .kk-show-photo {
                width: 100%;
                max-width: 440px;
                height: auto;
                aspect-ratio: 4 / 3;
                margin-left: auto;
                margin-right: auto;
            }
        }
    </style>
@endonce
